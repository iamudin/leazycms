<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Leazycms\Web\Services\BlocklistService;

/**
 * Percobaan dari luar ke semua website, dihitung dari log yang dibaca PlatformPulse. Hanya melaporkan, tidak memblokir siapa pun.
 * Yang ditolak karena IP-nya sudah diblokir dihitung sendiri, karena itu bukan percobaan baru.
 */
class ThreatReport
{
    /** Batas "Perlu dilihat". Di bawahnya wajar: robot pencari celah menyasar hampir semua website. */
    private const PERLU = ['celah' => 50, 'sandi' => 10, 'kode' => 3];

    /** Gagal masuk sebanyak ini dalam sehari lalu berhasil dari IP yang sama. */
    private const TEMBUS = 10;

    /** Lonjakan: paling sedikit sekian dalam 24 jam, dan sekian kali rata-rata harian sebelumnya. */
    private const LONJAK = [30, 5];

    private const DAFTAR = 8;

    /** @var array<string, array<int, array<string, int>>> ip => tenant => jenis => jumlah */
    private array $hitung = [];

    /** @var array<int, array<string, array{0:int,1:int}>> tenant => ip => [sebelumnya, 24 jam terakhir] */
    private array $waktu = [];

    /** @var array<int, array<string, array<int, array{0:string,1:bool}>>> tenant => ip => [waktu, berhasil] */
    private array $masuk = [];

    private array $akhir = [];

    private array $crawler = [];

    private ?string $awal = null;

    private string $sehari;

    private array $kata;

    /** @param array<string, int> $milik host => nomor tenant, termasuk website utama dan akun demo */
    public function __construct(private array $milik, private Carbon $kini)
    {
        $this->sehari = $kini->copy()->subDay()->format('Y-m-d H:i:s');
        $this->kata = array_map('strtolower', forbidden_keyword());
    }

    /** @param array{waktu:string,jenis:string,pesan:string,konteks:array} $c */
    public function catat(array $c): void
    {
        $k = $c['konteks'];
        $ip = is_string($k['ip'] ?? null) && filter_var($k['ip'], FILTER_VALIDATE_IP) ? $k['ip'] : null;
        $id = $this->milik[strtolower(is_string($k['situs'] ?? null) ? $k['situs'] : '')] ?? null;
        if (in_array($c['jenis'], ['keamanan', 'masuk'], true) && ($this->awal === null || $c['waktu'] < $this->awal)) {
            $this->awal = $c['waktu'];
        }
        if (!$ip || !$id) {
            return;
        }
        if ($c['jenis'] === 'masuk') {
            $berhasil = str_starts_with($c['pesan'], 'Login berhasil') && ($k['cara'] ?? '') !== 'Lewat tautan sekali pakai';
            $gagal = str_starts_with($c['pesan'], 'Gagal login') || str_starts_with($c['pesan'], 'Login ditahan');
            if (($berhasil || $gagal) && count($this->masuk[$id][$ip] ?? []) < 1000) {
                $this->masuk[$id][$ip][] = [$c['waktu'], $berhasil];
            }
            $jenis = $gagal ? 'sandi' : null;
        } else {
            $jenis = $c['jenis'] === 'keamanan' && empty($k['user']) && empty($k['user_id']) ? $this->jenis($c['pesan'], $k) : null;
        }
        if (!$jenis) {
            return;
        }
        $this->hitung[$ip][$id][$jenis] = ($this->hitung[$ip][$id][$jenis] ?? 0) + 1;
        $this->akhir[$ip] = max($this->akhir[$ip] ?? '', $c['waktu']);
        if (is_string($k['browser'] ?? null)) {
            $this->crawler[$ip] = Str::contains($k['browser'], ['google', 'bing', 'msnbot'], true) ? $k['browser'] : ($this->crawler[$ip] ?? '');
        }
        if ($jenis !== 'tertahan') {
            $this->waktu[$id][$ip] ??= [0, 0];
            $this->waktu[$id][$ip][$c['waktu'] >= $this->sehari ? 1 : 0]++;
        }
    }

    private function jenis(string $pesan, array $k): ?string
    {
        if (preg_match('/^(Potentially dangerous|Malicious file)/', $pesan)) {
            return 'kode';
        }
        if (!str_starts_with($pesan, 'Forbidden Access Attempt')) {
            return null;
        }
        $sebab = is_string($k['message'] ?? null) ? $k['message'] : '';
        if (str_starts_with($sebab, 'Access Denied (Blocked')) {
            return 'tertahan';
        }

        // Catatan dari versi lama tidak menyebut sebabnya, jadi dikenali dari alamatnya. Penolakan lain, misalnya tautan kedaluwarsa, bukan ancaman.
        return $sebab === BlocklistService::KATA_TERLARANG || ($sebab === '' && Str::contains(strtolower(is_string($k['url'] ?? null) ? $k['url'] : ''), $this->kata)) ? 'celah' : null;
    }

    /**
     * @param array<int, string> $nama nomor tenant => nama
     * @return array{situs:array,ip:array,jumlah:array,mendesak:array}
     */
    public function hasil(array $nama): array
    {
        $crawler = array_filter($this->crawler);
        foreach (SearchBot::banyak(array_map(fn ($ip, $b) => [(string) $ip, $b], array_keys($crawler), $crawler), 10) as $ip => $status) {
            if ($status === SearchBot::ASLI) {
                unset($this->hitung[$ip]);
            }
        }
        $situs = [];
        $ips = [];
        foreach ($this->hitung as $ip => $tujuan) {
            $ip = (string) $ip;
            foreach ($tujuan as $id => $jenis) {
                $s = $situs[$id] ?? ['id' => $id, 'nama' => $nama[$id] ?? '', 'n' => 0, 'celah' => 0, 'sandi' => 0, 'kode' => 0, 'tertahan' => 0, 'ip' => [], 'lama' => 0, 'baru' => 0];
                foreach ($jenis as $j => $n) {
                    $s[$j] += $n;
                }
                $baru = array_sum($jenis) - ($jenis['tertahan'] ?? 0);
                $s['n'] += $baru;
                $baru && $s['ip'][$ip] = $baru;
                $s['lama'] += $this->waktu[$id][$ip][0] ?? 0;
                $s['baru'] += $this->waktu[$id][$ip][1] ?? 0;
                $situs[$id] = $s;
            }
            $gabung = array_merge_recursive(...array_values($tujuan));
            $gabung = array_map(fn ($n) => array_sum((array) $n), $gabung);
            $n = array_sum($gabung);
            if (count($tujuan) > 1 || $n >= self::PERLU['sandi']) {
                $ips[$ip] = ['ip' => $ip, 'n' => $n, 'jenis' => array_keys(array_diff_key($gabung, ['tertahan' => 1])), 'situs' => array_values(array_map(fn ($id) => $nama[$id] ?? '', array_keys($tujuan))), 'akhir' => $this->akhir[$ip],
                    'pernahMasuk' => array_values(array_map(fn ($id) => $nama[$id] ?? '', array_keys(array_filter($this->masuk, fn ($m) => (bool) array_filter($m[$ip] ?? [], fn ($p) => $p[1])))))];
            }
        }
        $jumlah = ['baru' => array_sum(array_column($situs, 'n')), 'tertahan' => array_sum(array_column($situs, 'tertahan')), 'ip' => count($this->hitung)];

        $hari = $this->awal ? max(0, (strtotime($this->sehari) - strtotime($this->awal)) / 86400) : 0;
        foreach ($situs as $id => $s) {
            $sebab = [];
            if ($tembus = $this->tembus($id)) {
                $sebab[] = "$tembus[1] kali gagal masuk, lalu berhasil dari IP yang sama ($tembus[0])";
            }
            if ($hari >= 3 && $s['baru'] >= self::LONJAK[0] && $s['baru'] >= self::LONJAK[1] * $s['lama'] / $hari) {
                $sebab[] = $s['baru'] . ' percobaan dalam 24 jam, biasanya ' . ($s['lama'] / $hari < 1 ? 'kurang dari 1' : (int) round($s['lama'] / $hari)) . ' per hari';
            }
            $situs[$id]['sebab'] = $sebab;
            $situs[$id]['tembus'] = $tembus[0] ?? null;
            $situs[$id]['tingkat'] = $sebab ? 2 : (int) (bool) array_filter(self::PERLU, fn ($batas, $j) => $s[$j] >= $batas, ARRAY_FILTER_USE_BOTH);
        }
        usort($situs, fn ($a, $b) => [$b['tingkat'], $b['n'], $b['tertahan']] <=> [$a['tingkat'], $a['n'], $a['tertahan']]);
        usort($ips, fn ($a, $b) => [count($b['situs']), $b['n']] <=> [count($a['situs']), $a['n']]);
        $banyak = count($situs);
        $mendesak = array_values(array_filter($situs, fn ($s) => $s['tingkat'] === 2));
        $situs = array_slice($situs, 0, self::DAFTAR);
        $ips = array_slice($ips, 0, self::DAFTAR);
        foreach ($situs as &$s) {
            arsort($s['ip']);
            $s['jumlahIp'] = count($s['ip']);
            $s['ip'] = (string) array_key_first($s['ip']);
        }
        unset($s);
        $lokasi = IpLocation::banyak(array_filter([...array_column($ips, 'ip'), ...array_column($situs, 'ip')]), 12);

        return [
            'situs' => array_map(fn ($s) => array_diff_key($s, ['lama' => 1, 'baru' => 1]) + ['lokasi' => $lokasi[$s['ip']]['teks'] ?? null], $situs),
            'ip' => array_map(fn ($i) => $i + ['lokasi' => $lokasi[$i['ip']]['teks'] ?? null], $ips),
            'jumlah' => $jumlah + ['situs' => $banyak],
            'mendesak' => array_map(fn ($s) => ['id' => $s['id'], 'nama' => $s['nama'], 'sebab' => $s['sebab'], 'masuk' => (bool) $s['tembus']], $mendesak),
        ];
    }

    /** @return array{0:string,1:int}|null IP dan jumlah gagalnya */
    private function tembus(int $id): ?array
    {
        foreach ($this->masuk[$id] ?? [] as $ip => $daftar) {
            usort($daftar, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);
            $gagal = [];
            foreach ($daftar as [$waktu, $berhasil]) {
                if (!$berhasil) {
                    $gagal[] = strtotime($waktu);
                    continue;
                }
                $n = count(array_filter($gagal, fn ($t) => $t >= strtotime($waktu) - 86400));
                if ($n >= self::TEMBUS) {
                    return [(string) $ip, $n];
                }
            }
        }

        return null;
    }
}
