<?php

namespace Leazycms\Web\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Jumlah pengunjung yang boleh dilihat umum: teks di website (otomatis atau dari template) dan gambar stats.webp. Hanya jumlah, tanpa data perorangan. */
class PublicStats
{
    public const PENANDA = 'data-lz-statistik';

    public const LABEL = ['online' => 'Sedang online', 'hari_ini' => 'Hari ini', 'kemarin' => 'Kemarin', 'bulan_ini' => 'Bulan ini', 'total' => 'Total'];

    private const SIMPAN = 300;

    /** @return array<string, int> pengunjung unik per hari, tanpa bot; disimpan 5 menit */
    public static function angka(): array
    {
        $tenant = config('modules.multisite_enabled') && app()->has('tenant') ? (int) tenant()->id : null;
        $host = strtolower(request()->getHost());
        $kunci = 'statistik_publik:' . ($tenant ?? 0) . ':' . md5($host) . ':' . CarbonImmutable::today()->toDateString();
        $angka = Cache::get($kunci);
        if (!is_array($angka) || array_diff_key(self::LABEL, $angka)) {
            $angka = self::hitung($tenant, $host);
            Cache::put($kunci, $angka, self::SIMPAN);
        }

        return $angka;
    }

    public static function teks(int $n): string
    {
        return number_format($n, 0, ',', '.');
    }

    /** Dipasang di bawah footer bila dinyalakan di Pengaturan. Template yang sudah menampilkannya sendiri tidak dipasangi lagi. */
    public static function otomatis(string $html): string
    {
        if (get_option('visitor_stats') !== 'Y' || str_contains($html, self::PENANDA) || preg_match('~\bstats\.webp\b~', $html)) {
            return $html;
        }
        $isi = (string) rescue(fn () => view('cms::layouts.statistik', ['otomatis' => true])->render(), '');
        $di = strripos($html, '</footer>');
        $di = $di !== false ? $di + 9 : strripos($html, '</body>');

        return $di === false ? $html : substr_replace($html, $isi, $di, 0);
    }

    /** Hanya dari halaman website ini sendiri, supaya angkanya tidak dipajang atau dikumpulkan website lain. */
    public static function dariSitusIni(Request $request): bool
    {
        return $request->headers->get('Sec-Fetch-Site') === 'same-origin'
            || strcasecmp((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST), $request->getHost()) === 0;
    }

    public static function gambar(bool $terang): string
    {
        $angka = self::angka();
        $kunci = 'statistik_gambar:' . md5(json_encode([$angka, $terang]));
        $ada = Cache::get($kunci);
        if (is_string($ada) && ($isi = base64_decode($ada, true))) {
            return $isi;
        }
        $isi = self::lukis($angka, $terang);
        Cache::put($kunci, base64_encode($isi), self::SIMPAN);

        return $isi;
    }

    private static function hitung(?int $tenant, string $host): array
    {
        $milik = fn (string $tabel) => DB::table($tabel)->when($tenant, fn ($q) => $q->where('tenant_id', $tenant));
        $polos = preg_replace('/^www\./', '', $host);
        // Domain selalu disebut, karena indeksnya berawal dari domain. Tenant bisa dibuka dari beberapa domain.
        $domain = array_values(array_unique(array_merge([$polos, 'www.' . $polos], $tenant && !is_main_domain() ? $milik('analytics_daily')->distinct()->pluck('domain')->all() : [])));
        $hari = CarbonImmutable::today();
        $harian = fn () => $milik('analytics_daily')->whereIn('domain', $domain)->where('type', 'unique_total');
        $tanggal = fn (CarbonImmutable $t) => (int) $harian()->where('date', $t->toDateString())->sum('count');
        $online = $milik('analytics_visitors')->whereIn('domain', $domain)->where('device', '!=', 'bot')->whereBetween('last_seen_at', [now()->subMinutes(5), now()->addMinutes(5)])->count();
        $hariIni = $tanggal($hari);
        $tambah = $hariIni === 0 ? 1 : 0; // kunjungan yang sedang berlangsung baru dicatat setelah halamannya terkirim

        return [
            'online' => max(1, $online),
            'hari_ini' => $hariIni + $tambah,
            'kemarin' => $tanggal($hari->subDay()),
            'bulan_ini' => (int) $harian()->where('date', '>=', $hari->startOfMonth()->toDateString())->sum('count') + $tambah,
            'total' => (int) $harian()->sum('count') + $tambah,
        ];
    }

    private static function lukis(array $angka, bool $terang): string
    {
        [$latar, $tulis, $redup, $garis] = $terang ? [0xFFFFFF, 0x111827, 0x4B5563, 0xE5E7EB] : [0x111827, 0xFFFFFF, 0xC3CAD5, 0x374151];
        $huruf = fn (bool $tebal) => __DIR__ . '/../public/fonts/Poppins-' . ($tebal ? 'Bold' : 'Regular') . '.ttf';
        $lebar = 800;
        $tinggi = 480;
        $g = imagecreatetruecolor($lebar, $tinggi);
        imagefill($g, 0, 0, $latar);
        $tulisan = function (string $teks, int $x, int $y, float $ukuran, bool $tebal, int $warna, bool $kanan = false) use ($g, $huruf) {
            $k = imagettfbbox($ukuran, 0, $huruf($tebal), $teks);
            imagettftext($g, $ukuran, 0, $kanan ? $x - $k[2] : $x - $k[0], $y, $warna, $huruf($tebal), $teks);

            return $k[2] - $k[0];
        };
        $tulisan('Pengunjung website', 48, 84, 25, true, $tulis);
        $n = $tulisan(self::teks($angka['online']) . ' online', $lebar - 48, 84, 21, false, $tulis, true);
        // Dilukis besar lalu dikecilkan, supaya tepinya halus
        $titik = imagecreatetruecolor(128, 128);
        imagefill($titik, 0, 0, $latar);
        imagefilledellipse($titik, 64, 64, 120, 120, $terang ? 0x15803D : 0x4ADE80);
        imagecopyresampled($g, $titik, $lebar - 48 - $n - 30, 67, 0, 0, 16, 16, 128, 128);
        imagefilledrectangle($g, 48, 122, $lebar - 48, 123, $garis);
        foreach (['hari_ini', 'kemarin', 'bulan_ini', 'total'] as $i => $k) {
            [$x, $y] = [48 + ($i % 2) * 368, 184 + intdiv($i, 2) * 148];
            $tulisan(self::LABEL[$k], $x, $y, 21, false, $redup);
            $teks = self::teks($angka[$k]);
            $ukuran = 43;
            while ($ukuran > 20 && ($b = imagettfbbox($ukuran, 0, $huruf(true), $teks)) && $b[2] - $b[0] > 330) {
                $ukuran--;
            }
            $tulisan($teks, $x, $y + 66, $ukuran, true, $tulis);
        }
        ob_start();
        imagewebp($g, null, 90);

        return (string) ob_get_clean();
    }
}
