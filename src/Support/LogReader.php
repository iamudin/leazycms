<?php

namespace Leazycms\Web\Support;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Pembaca catatan di storage/logs. Tiap catatan dikelompokkan menurut jenisnya dan disaring lagi sebelum tampil,
 * karena catatan lama ditulis sebelum LogSensor ada dan bisa memuat password.
 */
class LogReader
{
    /** kunci => [nama, ikon, warna, penjelasan] */
    public const JENIS = [
        'error' => ['Kesalahan', 'fa-exclamation-triangle', '#b42318', 'Halaman atau proses yang gagal dijalankan'],
        'keamanan' => ['Keamanan', 'fa-shield', '#b45309', 'Akses yang ditolak dan kiriman berbahaya'],
        'masuk' => ['Login', 'fa-sign-in', '#6d28d9', 'Percobaan masuk ke panel, berhasil maupun gagal'],
        'akun' => ['Akun & akses', 'fa-key', '#be185d', 'Reset password, perubahan akun, dan hak akses'],
        'aktivitas' => ['Aktivitas', 'fa-pencil', '#2563eb', 'Data yang ditambah, diubah, atau dihapus'],
        'media' => ['Media', 'fa-picture-o', '#0f766e', 'Berkas yang diunggah dan dihapus'],
        'backup' => ['Backup', 'fa-database', '#15803d', 'Pembuatan backup, pemulihan, dan Google Drive'],
        'layanan' => ['Layanan luar', 'fa-plug', '#0369a1', 'Email, cPanel, pembayaran, dan layanan lain'],
        'lain' => ['Lainnya', 'fa-file-text-o', '#475569', 'Catatan yang tidak masuk jenis lain'],
    ];

    public const TINGKAT = ['parah' => 'Kesalahan', 'warning' => 'Peringatan', 'info' => 'Informasi'];

    /** Awal pesan => [jenis, judul]. Judul kosong berarti pesannya sendiri yang ditampilkan. */
    private const POLA = [
        '/^CREATE ACTION/' => ['aktivitas', 'Mengirim atau menambah data'],
        '/^UPDATE ACTION/' => ['aktivitas', 'Mengubah data'],
        '/^DELETE ACTION/' => ['aktivitas', 'Menghapus data'],
        '/^Catatan log dihapus/' => ['aktivitas', 'Menghapus catatan log'],
        '/^Forbidden Access Attempt/' => ['keamanan', 'Akses ditolak'],
        '/^Potentially dangerous code/' => ['keamanan', 'Kiriman berisi kode berbahaya ditolak'],
        '/^Malicious file/' => ['keamanan', 'Berkas berbahaya ditolak'],
        '/^SafeViewEngine/' => ['keamanan', 'Template berisi kode terlarang'],
        '/^Gagal login/' => ['masuk', 'Gagal masuk'],
        '/^Login ditahan/' => ['masuk', 'Percobaan masuk ditahan'],
        '/^Login berhasil/' => ['masuk', 'Berhasil masuk'],
        '/^Keluar dari panel/' => ['masuk', 'Keluar dari panel'],
        '/^File uploaded/' => ['media', 'Berkas diunggah'],
        '/^(Media Manager: )?File deleted/' => ['media', 'Berkas dihapus'],
        '/^(File upload error|Disk (fallback )?\[|Penyimpanan "|Media Manager)/' => ['media', 'Penyimpanan berkas bermasalah'],
        '/^(Backup|Pemulihan|Pengembalian|Berkas tidak bisa dikembalikan)/' => ['backup', ''],
        '/^Google Drive/' => ['backup', 'Google Drive bermasalah'],
        '/^(cPanel|Gagal (membuat|hapus) (alias )?cPanel|Domain .{1,80} belum masuk cPanel|Gagal menambah domain)/' => ['layanan', 'cPanel menolak permintaan'],
        '/^(Send Mail|Failed to send)/' => ['layanan', 'Email gagal terkirim'],
        '/^(Push|Webhook|Verifikasi Google|Jawaban toko|cURL error)/' => ['layanan', ''],
        '/^Server Error Occurred/' => ['error', 'Halaman gagal dibuka'],
        '/^SQLSTATE/' => ['error', 'Kesalahan basis data'],
        '/^View \[/' => ['error', 'Tampilan tidak ditemukan'],
        '/^Allowed memory size/' => ['error', 'Memori server tidak cukup'],
        '/^Maximum execution time/' => ['error', 'Proses terlalu lama'],
    ];

    private const KEPALA = '/^\[(\d{4}-\d{2}-\d{2})[T ](\d{2}:\d{2}:\d{2})[^\]]*\] [\w.-]+?\.([A-Z]+): /';

    /** Berkas besar hanya dibaca bagian terbarunya. */
    private const MAKS_BACA = 64 * 1048576;

    private const LABEL = [
        'gps' => 'Lokasi GPS', 'akun' => 'Akun', 'url' => 'Alamat', 'ip' => 'Alamat IP', 'method' => 'Cara kirim', 'hasil' => 'Kode hasil', 'kolom' => 'Kolom yang dikirim', 'user' => 'Pengguna', 'user_id' => 'Pengguna', 'userId' => 'Pengguna',
        'request_id' => 'Kode laporan', 'message' => 'Pesan', 'referer' => 'Dari halaman', 'path' => 'Lokasi berkas', 'situs' => 'Website', 'sebab' => 'Sebab', 'browser' => 'Browser', 'os' => 'Sistem operasi', 'username' => 'Username',
        'info' => 'Keterangan', 'data' => 'Data', 'berubah' => 'Yang berubah', 'juga' => 'Juga', 'jawaban' => 'Jawaban sistem', 'isian_salah' => 'Isian yang salah', 'cara' => 'Cara', 'pengaman' => 'Salinan sebelumnya', 'batas' => 'Batas', 'file' => 'Berkas', 'line' => 'Baris', 'berkas' => 'Berkas',
    ];

    public static function folder(): string
    {
        return storage_path('logs');
    }

    /** @return array<string,array{nama:string,label:string,ukuran:int,harian:bool,lokasi:string}> Terbaru lebih dulu. */
    public static function berkas(): array
    {
        $hasil = [];
        foreach (glob(self::folder() . '/*.log') ?: [] as $lokasi) {
            if (is_link($lokasi) || !is_file($lokasi) || !($ukuran = filesize($lokasi))) {
                continue;
            }
            $nama = basename($lokasi);
            $hari = preg_match('/^laravel-(\d{4}-\d{2}-\d{2})\.log$/', $nama, $c) ? Carbon::parse($c[1])->locale('id') : null;
            $hasil[$nama] = [
                'nama' => $nama,
                'label' => !$hari ? 'Catatan lama (' . $nama . ')' : ($hari->isToday() ? 'Hari ini' : ($hari->isYesterday() ? 'Kemarin' : $hari->translatedFormat('l, j F Y'))),
                'ukuran' => $ukuran, 'harian' => (bool) $hari, 'lokasi' => $lokasi,
                'urut' => $hari ? '1' . $hari->format('Ymd') : '0' . filemtime($lokasi),
            ];
        }
        uasort($hasil, fn ($a, $b) => strcmp($b['urut'], $a['urut']));

        return $hasil;
    }

    /** Lama catatan harian disimpan sebelum terhapus sendiri. */
    public static function hari(): int
    {
        return (int) config('logging.channels.daily.days', 14);
    }

    /**
     * @param array<string,array> $berkas dari berkas()
     * @param array{jenis:string,cari:string,tingkat:string} $saring
     * @return array{daftar:LengthAwarePaginator,jumlah:array<string,int>,terpotong:bool}
     */
    public static function baca(array $berkas, array $saring, int $hal = 1, int $per = 40): array
    {
        $jumlah = array_fill_keys(['', ...array_keys(self::JENIS)], 0);
        $cocok = [];
        $sisa = self::MAKS_BACA;
        $terpotong = false;
        foreach ($berkas as $b) {
            if ($sisa <= 0) {
                $terpotong = true;
                break;
            }
            $ini = [];
            foreach (self::telusuri($b['lokasi'], $sisa) as [$letak, $panjang, $tingkat, $pesan, $baris]) {
                if ($saring['tingkat'] !== '' && self::tingkat($tingkat) !== $saring['tingkat']) {
                    continue;
                }
                [$jenis, $judul] = self::kenali($pesan, $tingkat, $baris);
                if ($saring['cari'] !== '' && !self::memuat($baris, $judul, $saring['cari'])) {
                    continue;
                }
                $jumlah['']++;
                $jumlah[$jenis]++;
                if ($saring['jenis'] === '' || $saring['jenis'] === $jenis) {
                    $ini[] = "$letak:$panjang:{$b['nama']}";
                }
            }
            $terpotong = $terpotong || $b['ukuran'] > $sisa;
            $sisa -= $b['ukuran'];
            array_push($cocok, ...array_reverse($ini));
        }
        $total = count($cocok);
        $hal = max(1, min($hal, (int) ceil($total / $per) ?: 1));
        $baris = array_map(function ($c) use ($berkas) {
            [$letak, $panjang, $nama] = explode(':', $c, 3);

            return self::urai((string) file_get_contents($berkas[$nama]['lokasi'], false, null, (int) $letak, min((int) $panjang, 262144)));
        }, array_slice($cocok, ($hal - 1) * $per, $per));

        return [
            'daftar' => new LengthAwarePaginator(self::ringkas(array_filter($baris)), $total, $per, $hal, ['path' => LengthAwarePaginator::resolveCurrentPath()]),
            'jumlah' => $jumlah,
            'terpotong' => $terpotong,
        ];
    }

    /** @return \Generator<array{0:int,1:int,2:string,3:string,4:string}> letak, panjang, tingkat, awal pesan, baris pertama */
    private static function telusuri(string $lokasi, int $maks): \Generator
    {
        if (!($fh = @fopen($lokasi, 'rb'))) {
            return;
        }
        $letak = max(0, filesize($lokasi) - $maks);
        if ($letak) {
            fseek($fh, $letak);
            $letak += strlen((string) fgets($fh));
        }
        $kini = null;
        while (($baris = fgets($fh)) !== false) {
            if ($baris[0] === '[' && preg_match(self::KEPALA, $baris, $c)) {
                if ($kini) {
                    yield [$kini[0], $letak - $kini[0], ...array_slice($kini, 1)];
                }
                $kini = [$letak, $c[3], substr($baris, strlen($c[0]), 160), $baris];
            }
            $letak += strlen($baris);
        }
        if ($kini) {
            yield [$kini[0], $letak - $kini[0], ...array_slice($kini, 1)];
        }
        fclose($fh);
    }

    /**
     * Catatan login, aktivitas, dan keamanan sejak waktu tertentu, terlama lebih dulu dalam tiap berkas. Untuk ringkasan, bukan untuk ditampilkan mentah.
     *
     * @return \Generator<array{waktu:string,jenis:string,pesan:string,konteks:array}>
     */
    public static function sejak(Carbon $dari, int $maks = 32 * 1048576): \Generator
    {
        $batas = $dari->format('Y-m-d H:i:s');
        foreach (self::berkas() as $b) {
            if ($maks <= 0) {
                return;
            }
            if (!$b['harian'] || substr($b['nama'], 8, 10) < substr($batas, 0, 10)) {
                continue;
            }
            foreach (self::telusuri($b['lokasi'], $maks) as [, , $tingkat, $pesan, $baris]) {
                $waktu = substr($baris, 1, 10) . ' ' . substr($baris, 12, 8);
                if ($waktu < $batas || !in_array($jenis = self::kenali($pesan, $tingkat, $baris)[0], ['masuk', 'akun', 'aktivitas', 'keamanan'], true) || !preg_match(self::KEPALA, $baris, $c)) {
                    continue;
                }
                [$teks, $konteks] = self::pisah(substr($baris, strlen($c[0])));
                yield ['waktu' => $waktu, 'jenis' => $jenis, 'pesan' => $teks, 'konteks' => LogSensor::isi($konteks)];
            }
            $maks -= $b['ukuran'];
        }
    }

    /** @return array{0:string,1:string} */
    private static function kenali(string $pesan, string $tingkat, string $baris): array
    {
        // Tanda kutip di dalam isi selalu didahului garis miring, jadi penanda ini tidak bisa dipalsukan lewat isian
        if (preg_match('/[{,]"jenis":"(\w+)"/', $baris, $c) && isset(self::JENIS[$c[1]])) {
            return [$c[1], ''];
        }
        foreach (self::POLA as $pola => $hasil) {
            if (preg_match($pola, $pesan)) {
                return $hasil;
            }
        }

        return self::tingkat($tingkat) === 'parah' ? ['error', 'Kesalahan program'] : ['lain', ''];
    }

    private static function tingkat(string $tingkat): string
    {
        return match ($tingkat) {
            'DEBUG', 'INFO', 'NOTICE' => 'info',
            'WARNING' => 'warning',
            default => 'parah',
        };
    }

    /** Dicari di teks yang tampil, bukan isi mentahnya, supaya pencarian tidak bisa dipakai menebak isi yang disembunyikan. */
    private static function memuat(string $baris, string $judul, string $cari): bool
    {
        if ($judul !== '' && mb_stripos($judul, $cari) !== false) {
            return true;
        }
        if (mb_stripos(str_replace('\\/', '/', $baris), $cari) === false) {
            return false;
        }
        $isi = self::urai($baris);

        return $isi && mb_stripos(implode("\n", [$isi['uraian'], $isi['siapa'], $isi['ip'], ...array_values($isi['rincian'])]), $cari) !== false;
    }

    /** @return array<string,mixed>|null */
    public static function urai(string $teks): ?array
    {
        if (!preg_match(self::KEPALA, $teks, $c)) {
            return null;
        }
        $sisa = substr($teks, strlen($c[0]));
        [$pesan, $konteks, $jejak] = self::pisah($sisa);
        [$jenis, $judul] = self::kenali($pesan, $c[3], strtok($teks, "\n") ?: '');
        $aksi = isset($konteks['jenis']);
        $gps = $konteks['gps'] ?? null;
        $gps = is_array($gps) && is_numeric($gps['lat'] ?? null) && is_numeric($gps['lon'] ?? null) ? ['lat' => (float) $gps['lat'], 'lon' => (float) $gps['lon'], 'akurasi' => (int) ($gps['akurasi'] ?? 0)] : null;
        if ($gps) {
            $konteks['gps'] = "{$gps['lat']}, {$gps['lon']} (ketelitian {$gps['akurasi']} m)";
        }
        unset($konteks['jenis'], $konteks['perihal'], $konteks['tenant_id']);
        $konteks = LogSensor::isi($konteks);
        $galat = $konteks['galat'] ?? null;
        unset($konteks['galat']);
        // Bentuk lama: rincian login dan media ditulis di dalam pesannya
        if (preg_match('/^Gagal login untuk username: (.*) dari IP: (\S+) ?(.*)$/s', $pesan, $l)) {
            $konteks += ['username' => LogSensor::username(LogSensor::teks($l[1], 100)), 'ip' => $l[2]] + LogSensor::perangkat($l[3]);
            $pesan = 'Gagal login';
        }
        $pesan = LogSensor::teks(trim($pesan), 700);
        $user = $konteks['user'] ?? $konteks['user_id'] ?? $konteks['userId'] ?? null;
        $siapa = is_array($user) ? (string) ($user['name'] ?? ('Pengguna nomor ' . ($user['id'] ?? '?'))) : ($user ? (is_numeric($user) ? "Pengguna nomor $user" : (string) $user) : '');
        $url = (string) ($konteks['url'] ?? '');
        $url = $url !== '' && !str_contains($url, '://') ? '/' . ltrim($url, '/') : $url;
        $uraian = match (true) {
            $aksi => implode('. ', array_filter([(string) ($konteks['data'] ?? ''), empty($konteks['berubah']) ? '' : 'Yang berubah: ' . implode(', ', (array) $konteks['berubah'])])) ?: (string) ($konteks['jawaban'] ?? $url),
            $jenis === 'aktivitas' => $url ?: $pesan,
            $jenis === 'masuk' => trim((isset($konteks['username']) ? 'Username ' . $konteks['username'] : $pesan) . (isset($konteks['sebab']) ? ': ' . $konteks['sebab'] : '')),
            str_starts_with($pesan, 'Catatan log dihapus') => ($konteks['berkas'] ?? '') === 'semua' ? 'Semua berkas' : (string) ($konteks['berkas'] ?? ''),
            str_starts_with($pesan, 'Forbidden Access') => $url . (($konteks['message'] ?? '') !== '' ? ' (' . $konteks['message'] . ')' : ''),
            str_starts_with($pesan, 'Server Error') => ($konteks['message'] ?? '') . ' di ' . $url,
            str_starts_with($pesan, 'Potentially dangerous') => $url . ' (' . ($konteks['info'] ?? '') . ')',
            default => preg_replace('/^(File (uploaded|deleted)|Malicious file detected in upload|Media Manager: File deleted):? /', '', $pesan),
        };
        $rincian = [];
        foreach ($konteks as $nama => $nilai) {
            $nilai = is_array($nilai) ? implode(', ', array_map(fn ($v, $k) => (is_int($k) ? '' : "$k: ") . (is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)), $nilai, array_keys($nilai))) : (is_bool($nilai) ? ($nilai ? 'ya' : 'tidak') : (string) $nilai);
            if ($nilai !== '') {
                $rincian[self::LABEL[$nama] ?? Str::headline((string) $nama)] = $nama === 'user' || $nama === 'user_id' || $nama === 'userId' ? $siapa . (is_array($user) && isset($user['id']) ? " (nomor {$user['id']}" . (isset($user['peran']) ? ", {$user['peran']}" : '') . ')' : '') : $nilai;
            }
        }
        if (is_array($galat)) {
            $jejak = (array) ($galat['jejak'] ?? []);
            foreach (['kelas' => 'Jenis error', 'pesan' => 'Pesan', 'di' => 'Letak', 'sebab' => 'Penyebab awal', 'sql' => 'Perintah database'] as $k => $label) {
                if (is_string($galat[$k] ?? null)) {
                    $rincian[$label] = $galat[$k];
                }
            }
        }

        return [
            'waktu' => Carbon::parse("$c[1] $c[2]"), 'tingkat' => self::tingkat($c[3]), 'jenis' => $jenis,
            'judul' => $judul ?: Str::limit($pesan, 90), 'uraian' => $judul || $aksi ? Str::limit(trim($uraian), 260) : (mb_strlen($pesan) > 90 ? Str::limit($pesan, 260) : ''),
            'perangkat' => implode(', ', array_filter([(string) ($konteks['browser'] ?? ''), (string) ($konteks['os'] ?? '')])),
            'siapa' => $siapa, 'ip' => (string) ($konteks['ip'] ?? ''), 'peta' => $gps ? SignupOrigin::peta($gps) : null, 'situs' => (string) ($konteks['situs'] ?? ''),
            'rincian' => ($judul && $pesan !== $uraian && !preg_match('/^[A-Z][A-Za-z ]+$/', $pesan) ? ['Pesan lengkap' => $pesan] : []) + $rincian,
            'jejak' => array_map('strval', array_slice($jejak, 0, 12)), 'kali' => 1, 'sejak' => null,
        ];
    }

    /** Memisahkan pesan, konteks, dan jejak. @return array{0:string,1:array,2:array} */
    private static function pisah(string $sisa): array
    {
        $satu = strtok($sisa, "\n");
        $satu = $satu === false ? '' : rtrim($satu);
        for ($di = strpos($satu, ' {"'), $n = 0; $di !== false && $n < 8; $di = strpos($satu, ' {"', $di + 1), $n++) {
            $isi = json_decode(substr($satu, $di + 1), true);
            if (is_array($isi)) {
                return [substr($satu, 0, $di), $isi, []];
            }
        }
        // Bentuk lama: error ditulis utuh beserta jejaknya di baris-baris berikutnya
        $isi = [];
        $jejak = [];
        if (($di = strpos($sisa, ' {"')) !== false && preg_match('/\{"(?:userId":(\d+),")?(?:[^{}]{0,200}?")?exception":"\[object\] \(([\w\\\\]+)\(code: [^)]*\): (.*?) at ([^\s]+?):(\d+)\)/s', substr($sisa, $di), $c)) {
            $isi = array_filter(['userId' => (int) $c[1]]) + ['galat' => ['kelas' => str_replace('\\\\', '\\', $c[2]), 'di' => str_replace(base_path() . '/', '', stripslashes($c[4])) . ':' . $c[5]]];
            preg_match_all('/^#\d+ (.+)$/m', $sisa, $langkah);
            foreach ($langkah[1] as $l) {
                if (!str_contains($l, '/vendor/laravel/') && !str_contains($l, '/vendor/symfony/')) {
                    // Isi argumen fungsi tidak ditampilkan
                    $jejak[] = str_replace(base_path() . '/', '', preg_replace('/\(((?!\d+\):).)*\)\s*$/s', '()', $l) ?? '');
                }
            }
            $sisa = substr($sisa, 0, $di);
        } elseif ($di !== false) {
            // Konteks yang terpotong atau rusak tidak ditampilkan: isinya tidak bisa disaring per kolom
            $sisa = substr($sisa, 0, $di);
        }

        return [trim(preg_replace('/\n(\[stacktrace\]|#0 ).*$/s', '', $sisa) ?? ''), $isi, $jejak];
    }

    /** Catatan berurutan yang sama dijadikan satu dengan hitungannya. */
    private static function ringkas(array $baris): array
    {
        $hasil = [];
        foreach ($baris as $b) {
            $akhir = array_key_last($hasil);
            if ($akhir !== null && [$hasil[$akhir]['judul'], $hasil[$akhir]['uraian'], $hasil[$akhir]['siapa'], $hasil[$akhir]['ip'], $hasil[$akhir]['perangkat']] === [$b['judul'], $b['uraian'], $b['siapa'], $b['ip'], $b['perangkat']]) {
                $hasil[$akhir]['kali']++;
                $hasil[$akhir]['sejak'] = $b['waktu'];
                continue;
            }
            $hasil[] = $b;
        }

        return $hasil;
    }

    /** Isi berkas yang sudah disaring, untuk diunduh. */
    public static function salin(string $lokasi, callable $tulis): void
    {
        foreach (self::telusuri($lokasi, self::MAKS_BACA) as [$letak, $panjang]) {
            if ($b = self::urai((string) file_get_contents($lokasi, false, null, $letak, min($panjang, 262144)))) {
                $tulis('[' . $b['waktu']->format('Y-m-d H:i:s') . '] ' . self::JENIS[$b['jenis']][0] . ' | ' . $b['judul'] . ($b['uraian'] !== '' ? ' | ' . $b['uraian'] : '') . "\n");
                foreach ($b['rincian'] as $nama => $nilai) {
                    $tulis("    $nama: " . str_replace(["\r", "\n"], ' ', $nilai) . "\n");
                }
                foreach ($b['jejak'] as $l) {
                    $tulis("    - $l\n");
                }
            }
        }
    }
}
