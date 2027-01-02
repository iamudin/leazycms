<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Ringkasan keadaan semua tenant untuk admin website utama: apa yang perlu ditangani, siapa yang aktif, dan siapa yang baru.
 * Hanya membaca; tidak ada tenant yang diblokir atau dikirimi pesan dari sini. Website utama dan akun demo tidak dihitung.
 */
class PlatformPulse
{
    private const CACHE = 'kondisi_platform_3';

    private const MENIT = 10;

    private const HARI = 7;

    private const LAMA = 30;

    /** Batas supaya salah ketik biasa tidak dianggap mencurigakan. */
    private const GAGAL_MASUK = 10;

    private const AKSES_DITOLAK = 10;

    private const MINTA_SANDI = 3;

    private const PENUH = 85;

    public static function data(bool $segar = false): array
    {
        if ($segar) {
            Cache::forget(self::CACHE);
        }

        return Cache::remember(self::CACHE, self::MENIT * 60, fn () => self::hitung());
    }

    /** @return Collection<int, object> */
    private static function tenant(): Collection
    {
        $utama = parse_url((string) config('app.url'), PHP_URL_HOST);
        $opsi = DB::table('options')->whereNotNull('tenant_id')->whereIn('name', ['akun_demo', 'parked_domain', 'parked_domain_status'])->get(['tenant_id', 'name', 'value'])->groupBy('tenant_id')->map->pluck('value', 'name');

        return DB::table('tenants')->where('domain', '!=', $utama)->get(['id', 'name', 'domain', 'status', 'disk_space', 'created_at'])
            ->reject(fn ($t) => ($opsi[$t->id]['akun_demo'] ?? null) === '1')
            ->each(function ($t) use ($opsi) {
                $sendiri = (string) ($opsi[$t->id]['parked_domain'] ?? '');
                $t->host = array_values(array_unique(array_filter([$t->domain, in_array($opsi[$t->id]['parked_domain_status'] ?? 'verified', ['verified', ''], true) ? $sendiri : null])));
            })->keyBy('id');
    }

    private static function hitung(): array
    {
        $kini = Carbon::now();
        $sejak = $kini->copy()->subDays(self::HARI);
        $tenant = self::tenant();
        $nomor = $tenant->keys()->all();
        $milik = [];
        foreach ($tenant as $t) {
            foreach ($t->host as $h) {
                $milik[strtolower($h)] = $t->id;
            }
        }
        // Serangan dari luar dihitung untuk semua website, termasuk website utama dan akun demo
        $semua = DB::table('tenants')->get(['id', 'name', 'domain'])->keyBy('id');
        $ancaman = new ThreatReport($milik + $semua->mapWithKeys(fn ($t) => [strtolower($t->domain) => $t->id])->all(), $kini);
        $log = self::bacaLog($sejak, $milik, $ancaman);
        $ancaman = $ancaman->hasil($semua->map(fn ($t) => (string) $t->name)->all());
        $ancaman['situs'] = array_map(fn ($s) => $s + ['domain' => $semua[$s['id']]->domain], $ancaman['situs']);

        $konten = fn ($dari, $sampai) => DB::table('posts')->whereNull('deleted_at')->whereIn('tenant_id', $nomor)->where('type', '!=', 'media')->where('created_at', '>=', $dari)->where('created_at', '<', $sampai)->selectRaw('tenant_id, COUNT(*) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id')->map(fn ($n) => (int) $n);
        $kontenKini = $konten($sejak, $kini->copy()->addMinute());
        $masuk = DB::table('users')->whereNull('deleted_at')->whereIn('tenant_id', $nomor)->selectRaw('tenant_id, MAX(last_login_at) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id');
        $aktif = $tenant->filter(fn ($t) => ($log['aksi'][$t->id] ?? 0) > 0 || (($masuk[$t->id] ?? null) && $masuk[$t->id] >= $sejak->format('Y-m-d H:i:s')));
        $baru = fn ($dari, $sampai) => $tenant->filter(fn ($t) => $t->created_at >= $dari->format('Y-m-d H:i:s') && $t->created_at < $sampai->format('Y-m-d H:i:s'))->count();
        $minggu = $sejak->copy()->subDays(self::HARI);

        $temuan = self::temuan($tenant, $log, $masuk, $kini);
        foreach (array_reverse($ancaman['mendesak']) as $a) {
            $url = route('panel.logs', ['hari' => 'semua', 'status' => $a['masuk'] ? 'masuk' : 'keamanan', 'cari' => $semua[$a['id']]->domain]);
            // Gagal masuk website yang sama sudah tersebut di sini
            $temuan = array_values(array_filter($temuan, fn ($t) => $t['jenis'] !== 'masuk' || $t['url'] !== $url));
            array_unshift($temuan, ['jenis' => 'serangan', 'tingkat' => 1, 'tenant' => $a['nama'], 'teks' => implode('. ', $a['sebab']) . '.', 'url' => $url, 'daftar' => []]);
        }
        $pengunjung = DB::table('analytics_daily')->whereIn('domain', array_keys($milik))->where('type', 'unique_total')->where('date', '>', $sejak->format('Y-m-d'))->selectRaw('domain, SUM(count) as n')->groupBy('domain')->pluck('n', 'domain');
        $orang = [];
        foreach ($pengunjung as $d => $n) {
            $orang[$milik[strtolower($d)]] = ($orang[$milik[strtolower($d)]] ?? 0) + (int) $n;
        }

        $teratas = $tenant->map(fn ($t) => ['id' => $t->id, 'nama' => (string) $t->name, 'domain' => $t->domain, 'aksi' => $log['aksi'][$t->id] ?? 0, 'konten' => $kontenKini[$t->id] ?? 0, 'orang' => $orang[$t->id] ?? 0])
            ->filter(fn ($t) => $t['aksi'] + $t['konten'] > 0)->sortByDesc(fn ($t) => [$t['aksi'] + $t['konten'], $t['orang']])->take(6)->values()->all();
        $pendaftar = $tenant->sortByDesc(fn ($t) => [$t->created_at, $t->id])->take(6);
        $asal = SignupOrigin::untuk($pendaftar->keys()->all(), 6);
        $lokasi = IpLocation::banyak(array_merge(array_column($log['terbaru'], 'ip'), array_column($log['akun'], 'ip'), array_values($log['ipAkhir'])), 6);

        return [
            'waktu' => $kini->format('Y-m-d H:i:s'),
            'angka' => [
                'tenant' => $tenant->count(), 'aktif' => $aktif->count(),
                'baru' => $baru($sejak, $kini->copy()->addMinute()), 'baruLalu' => $baru($minggu, $sejak),
                'konten' => $kontenKini->sum(), 'kontenLalu' => $konten($minggu, $sejak)->sum(),
            ],
            'temuan' => $temuan,
            'ancaman' => $ancaman,
            'teratas' => array_map(fn ($t) => $t + ['lokasi' => $lokasi[$log['ipAkhir'][$t['id']] ?? '']['teks'] ?? null], $teratas),
            'terbaru' => array_map(fn ($a) => $a + ['tenant' => (string) $tenant[$a['id']]->name, 'lokasi' => $lokasi[$a['ip']]['teks'] ?? null], $log['terbaru']),
            'akun' => array_map(fn ($a) => $a + ['tenant' => $a['id'] ? (string) $tenant[$a['id']]->name : null, 'lokasi' => $lokasi[$a['ip']]['teks'] ?? null], $log['akun']),
            'pendaftar' => $pendaftar->map(fn ($t) => ['id' => $t->id, 'nama' => (string) $t->name, 'domain' => $t->domain, 'waktu' => (string) $t->created_at, 'asal' => $asal[$t->id]])->values()->all(),
        ];
    }

    /** @param array<string,int> $milik host => nomor tenant */
    private static function bacaLog(Carbon $sejak, array $milik, ThreatReport $ancaman): array
    {
        $h = ['aksi' => [], 'gagal' => [], 'ditahan' => [], 'ipGagal' => [], 'bahaya' => [], 'ditolak' => [], 'masuk' => [], 'ipAkhir' => [], 'terbaru' => [], 'akun' => [], 'minta' => [], 'ipMinta' => [], 'asing' => []];
        $waktuIp = [];
        foreach (LogReader::sejak($sejak) as $c) {
            $ancaman->catat($c);
            $k = $c['konteks'];
            $id = $milik[strtolower((string) (is_scalar($k['situs'] ?? null) ? $k['situs'] : ''))] ?? null;
            $ip = is_string($k['ip'] ?? null) ? $k['ip'] : '';
            if ($c['jenis'] === 'akun') {
                // Reset password terjadi di website utama, jadi pemiliknya dari catatan, bukan dari alamat halamannya
                $nomor = (int) (is_numeric($k['tenant_id'] ?? null) ? $k['tenant_id'] : 0);
                $dikenali = !empty($k['akun']);
                $milikTenant = $nomor ? in_array($nomor, $milik, true) : (bool) $id;
                $id = $nomor ? ($milikTenant ? $nomor : null) : $id;
                $minta = in_array('minta_sandi', (array) ($k['perihal'] ?? []), true);
                if ($minta && !$dikenali) {
                    $ip && $h['asing'][$ip] = ($h['asing'][$ip] ?? 0) + 1;
                } elseif (!$id) {
                    continue;
                } elseif ($minta) {
                    $h['minta'][$id] = ($h['minta'][$id] ?? 0) + 1;
                    $ip && $h['ipMinta'][$id][$ip] = ($h['ipMinta'][$id][$ip] ?? 0) + 1;
                } elseif ($ip && !str_ends_with($c['pesan'], ' gagal')) {
                    $h['masuk'][$id][$ip] = ($h['masuk'][$id][$ip] ?? 0) + 1;
                }
                $gps = is_array($k['gps'] ?? null) && is_numeric($k['gps']['lat'] ?? null) && is_numeric($k['gps']['lon'] ?? null) ? SignupOrigin::peta($k['gps']) : null;
                $h['akun'][] = ['id' => $id, 'waktu' => $c['waktu'], 'aksi' => Str::limit($c['pesan'], 90), 'akun' => Str::limit(is_string($k['akun']['username'] ?? null) ? $k['akun']['username'] : '', 50), 'ip' => $ip, 'peta' => $gps, 'gps' => is_string($k['gps'] ?? null) ? $k['gps'] : ''];
                count($h['akun']) > 200 && $h['akun'] = self::akhir($h['akun'], 6);
            }
            if (!$id) {
                continue;
            }
            $dikenal = !empty($k['user']) || !empty($k['user_id']);
            if ($c['jenis'] === 'masuk') {
                if (str_starts_with($c['pesan'], 'Gagal login')) {
                    $h['gagal'][$id] = ($h['gagal'][$id] ?? 0) + 1;
                    $ip && $h['ipGagal'][$id][$ip] = ($h['ipGagal'][$id][$ip] ?? 0) + 1;
                } elseif (str_starts_with($c['pesan'], 'Login ditahan')) {
                    $h['ditahan'][$id] = ($h['ditahan'][$id] ?? 0) + 1;
                } elseif (str_starts_with($c['pesan'], 'Login berhasil') && ($k['cara'] ?? '') !== 'Lewat tautan sekali pakai') {
                    $ip && $h['masuk'][$id][$ip] = ($h['masuk'][$id][$ip] ?? 0) + 1;
                }
            } elseif ($c['jenis'] === 'keamanan' && $dikenal) {
                $jenis = preg_match('/^(Potentially dangerous|Malicious file|SafeViewEngine)/', $c['pesan']) ? 'bahaya' : 'ditolak';
                $h[$jenis][$id] = ($h[$jenis][$id] ?? 0) + 1;
            } elseif (in_array($c['jenis'], ['aktivitas', 'akun'], true) && $dikenal) {
                $h['aksi'][$id] = ($h['aksi'][$id] ?? 0) + 1;
                $user = is_array($k['user'] ?? null) ? $k['user'] : [];
                $h['terbaru'][] = ['id' => $id, 'waktu' => $c['waktu'], 'siapa' => Str::limit((string) ($user['name'] ?? ''), 40), 'aksi' => Str::limit($c['pesan'], 90), 'data' => Str::limit(is_scalar($k['data'] ?? null) ? (string) $k['data'] : '', 90), 'ip' => $ip];
                if (count($h['terbaru']) > 200) {
                    $h['terbaru'] = self::akhir($h['terbaru'], 6);
                }
                if ($ip && $c['waktu'] >= ($waktuIp[$id] ?? '')) {
                    $waktuIp[$id] = $c['waktu'];
                    $h['ipAkhir'][$id] = $ip;
                }
            }
        }
        $h['terbaru'] = self::akhir($h['terbaru'], 6);
        $h['akun'] = self::akhir($h['akun'], 6);

        return $h;
    }

    private static function akhir(array $daftar, int $n): array
    {
        usort($daftar, fn ($a, $b) => strcmp($b['waktu'], $a['waktu']));

        return array_slice($daftar, 0, $n);
    }

    /** @return array<int, array{jenis:string,tingkat:int,tenant:?string,teks:string,url:string,daftar:array}> Paling mendesak lebih dulu. */
    private static function temuan(Collection $tenant, array $log, Collection $masuk, Carbon $kini): array
    {
        $hasil = [];
        $tambah = function (string $jenis, int $tingkat, ?object $t, string $teks, string $url, array $daftar = []) use (&$hasil) {
            $hasil[] = ['jenis' => $jenis, 'tingkat' => $tingkat, 'tenant' => $t ? (string) $t->name : null, 'teks' => $teks, 'url' => $url, 'daftar' => $daftar];
        };
        $catatan = fn (object $t, string $jenis) => route('panel.logs', ['hari' => 'semua', 'status' => $jenis, 'cari' => $t->domain]);
        $form = fn ($id) => route('tenant.edit', $id);

        foreach ($log['bahaya'] as $id => $n) {
            $tambah('bahaya', 1, $tenant[$id], "$n kiriman atau unggahan berbahaya dari penggunanya ditolak.", $catatan($tenant[$id], 'keamanan'));
        }
        // Negara tempat masuk dibandingkan dengan negara saat mendaftar
        $asal = SignupOrigin::untuk(array_keys($log['masuk']), 5);
        $tempat = IpLocation::banyak(array_merge(...array_map('array_keys', array_values($log['masuk']))), 8);
        foreach ($log['masuk'] as $id => $ips) {
            $negara = [];
            foreach (array_keys($ips) as $ip) {
                ($tempat[$ip]['negara'] ?? '') !== '' && $negara[$tempat[$ip]['negara']] = $tempat[$ip]['teks'];
            }
            $rumah = ($asal[$id]['lokasi']['negara'] ?? '') ?: 'id';
            unset($negara[$rumah]);
            if ($negara) {
                $tambah('negara', 1, $tenant[$id], 'Ada yang masuk atau mengubah akun dari negara lain: ' . implode('; ', array_slice($negara, 0, 3)) . '.', $form($id) . '#akun');
            }
        }
        foreach ($log['gagal'] + $log['ditahan'] as $id => $n) {
            $gagal = $log['gagal'][$id] ?? 0;
            $tahan = $log['ditahan'][$id] ?? 0;
            if ($gagal < self::GAGAL_MASUK && !$tahan) {
                continue;
            }
            $ip = $log['ipGagal'][$id] ?? [];
            arsort($ip);
            $ip = (string) array_key_first($ip);
            $letak = $ip !== '' ? IpLocation::banyak([$ip], 1)[$ip]['teks'] ?? '' : '';
            $tambah('masuk', 1, $tenant[$id], "$gagal kali gagal masuk" . ($tahan ? ", $tahan kali ditahan sementara" : '') . ($ip !== '' ? ". Terbanyak dari IP $ip" . ($letak ? " ($letak)" : '') : '') . '.', $catatan($tenant[$id], 'masuk'));
        }
        foreach (array_filter($log['minta'], fn ($n) => $n >= self::MINTA_SANDI) as $id => $n) {
            arsort($log['ipMinta'][$id]);
            $ip = (string) array_key_first($log['ipMinta'][$id] ?? ['' => 0]);
            $letak = $ip !== '' ? IpLocation::banyak([$ip], 1)[$ip]['teks'] ?? '' : '';
            $tambah('akun', 1, $tenant[$id], "Reset password diminta $n kali" . ($ip !== '' ? ", terbanyak dari IP $ip" . ($letak ? " ($letak)" : '') : '') . '.', route('panel.logs', ['hari' => 'semua', 'status' => 'akun', 'cari' => $ip]));
        }
        foreach (array_slice(array_filter($log['asing'], fn ($n) => $n >= self::MINTA_SANDI), 0, 5, true) as $ip => $n) {
            $letak = IpLocation::banyak([$ip], 1)[$ip]['teks'] ?? '';
            $tambah('akun', 1, null, "IP $ip" . ($letak ? " ($letak)" : '') . " meminta reset password $n kali tanpa akun yang cocok.", route('panel.logs', ['hari' => 'semua', 'status' => 'akun', 'cari' => $ip]));
        }
        foreach (array_filter($log['ditolak'], fn ($n) => $n >= self::AKSES_DITOLAK) as $id => $n) {
            $tambah('ditolak', 1, $tenant[$id], "Penggunanya $n kali membuka halaman yang dilarang.", $catatan($tenant[$id], 'keamanan'));
        }
        if (ContentGuard::siap()) {
            foreach (DB::table(ContentGuard::TABEL)->where('keadaan', ContentGuard::MENUNGGU)->whereIn('tenant_id', $tenant->keys())->selectRaw('tenant_id, COUNT(*) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id') as $id => $n) {
                $tambah('konten', 2, $tenant[$id], "$n konten ditahan dan menunggu keputusan Anda.", route('konten'));
            }
        }
        $tunggu = $tenant->only(TenantReview::nomor(TenantReview::MENUNGGU));
        if ($tunggu->isNotEmpty()) {
            $tambah('tinjau', 2, null, $tunggu->count() . ' website baru menunggu ditinjau.', route('tenant.index'), $tunggu->take(20)->map(fn ($t) => [(string) $t->name, $form($t->id)])->values()->all());
        }
        $pakai = DB::table('files')->selectRaw('host, SUM(file_size) as n')->groupBy('host')->pluck('n', 'host');
        foreach ($tenant as $t) {
            $batas = (int) $t->disk_space * 1048576;
            $persen = $batas > 0 ? (int) floor(collect($t->host)->sum(fn ($h) => (int) ($pakai[$h] ?? 0)) * 100 / $batas) : 0;
            if ($persen >= self::PENUH) {
                $tambah('penuh', 3, $t, "Penyimpanan terpakai $persen% dari " . number_format((int) $t->disk_space, 0, ',', '.') . ' MB.', $form($t->id) . '#izin');
            }
        }
        $batasLama = $kini->copy()->subDays(self::LAMA)->format('Y-m-d H:i:s');
        $batasBaru = $kini->copy()->subDays(self::HARI)->format('Y-m-d H:i:s');
        $diam = $tenant->filter(fn ($t) => $t->status === 'active' && $t->created_at < $batasBaru && !isset($log['aksi'][$t->id]));
        foreach ([
            ['belum', 'website belum pernah dimasuki pemiliknya sejak mendaftar.', fn ($t) => empty($masuk[$t->id])],
            ['lama', 'website sudah ' . self::LAMA . ' hari tidak dimasuki pemiliknya.', fn ($t) => !empty($masuk[$t->id]) && $masuk[$t->id] < $batasLama],
        ] as [$jenis, $teks, $cocok]) {
            $ada = $diam->filter($cocok);
            if ($ada->isNotEmpty()) {
                $tambah($jenis, 4, null, $ada->count() . ' ' . $teks, route('tenant.index'), $ada->sortBy('created_at')->take(20)->map(fn ($t) => [(string) $t->name, $form($t->id)])->values()->all());
            }
        }
        usort($hasil, fn ($a, $b) => $a['tingkat'] <=> $b['tingkat']);

        return $hasil;
    }

    /** Dari mana satu tenant mendaftar dan memakai panelnya, untuk memutuskan perlu diblokir atau tidak. */
    public static function lokasiTenant(object $tenant): array
    {
        $milik = [strtolower($tenant->domain) => 1];
        if ($sendiri = \Leazycms\Web\Models\Tenant::parkedDomainOf($tenant->id)) {
            $milik[strtolower($sendiri)] = 1;
        }
        $ip = [];
        foreach (LogReader::sejak(Carbon::now()->subDays(LogReader::hari())) as $c) {
            $k = $c['konteks'];
            $alamat = $k['ip'] ?? null;
            $masuk = $c['jenis'] === 'masuk' && str_starts_with($c['pesan'], 'Login berhasil') && ($k['cara'] ?? '') !== 'Lewat tautan sekali pakai';
            if (!is_string($alamat) || !is_string($k['situs'] ?? null) || !isset($milik[strtolower($k['situs'])]) || (!$masuk && (!in_array($c['jenis'], ['aktivitas', 'akun'], true) || empty($k['user'])))) {
                continue;
            }
            $ip[$alamat] ??= ['ip' => $alamat, 'masuk' => 0, 'aksi' => 0, 'akhir' => '', 'siapa' => []];
            $ip[$alamat][$masuk ? 'masuk' : 'aksi']++;
            $ip[$alamat]['akhir'] = max($ip[$alamat]['akhir'], $c['waktu']);
            $nama = is_array($k['user'] ?? null) ? ($k['user']['name'] ?? null) : ($k['username'] ?? null);
            is_string($nama) && count($ip[$alamat]['siapa']) < 3 && $ip[$alamat]['siapa'][$nama] = $nama;
        }
        uasort($ip, fn ($a, $b) => strcmp($b['akhir'], $a['akhir']));
        $jumlah = count($ip);
        $ip = array_slice($ip, 0, 10, true);
        $lokasi = IpLocation::banyak(array_keys($ip), 10);

        return [
            'asal' => SignupOrigin::untuk([(int) $tenant->id], 1)[(int) $tenant->id],
            'akses' => array_map(fn ($a) => $a + ['lokasi' => $lokasi[$a['ip']]['teks'] ?? null, 'negara' => $lokasi[$a['ip']]['negara'] ?? ''], array_values($ip)),
            'jumlah' => $jumlah,
        ];
    }
}
