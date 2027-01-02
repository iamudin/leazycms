<?php

namespace Leazycms\Web\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Memastikan crawler Google dan Bing benar-benar miliknya. Nama di user agent bisa ditulis siapa saja, jadi yang dipercaya
 * hanya DNS dua arah: IP menunjuk ke nama milik mesin pencari, dan nama itu menunjuk balik ke IP yang sama.
 */
class SearchBot
{
    public const ASLI = 'asli';

    public const PALSU = 'palsu';

    /** DNS tidak menjawab dengan benar, jadi belum bisa diputuskan. Jangan dipercaya: penyerang bisa merusak DNS-nya sendiri. */
    public const RAGU = 'ragu';

    private const MENGAKU = '/googlebot|googleother|google-inspectiontool|(?:storebot|adsbot|mediapartners)-google|bingbot|adidxbot|msnbot/i';

    /** googleusercontent.com sengaja tidak ada: nama itu dipakai server sewaan siapa saja. */
    private const MILIK = ['.googlebot.com' => 'Google', '.google.com' => 'Google', '.search.msn.com' => 'Bing'];

    private const DETIK = 4;

    /** Pengganti dns_get_record untuk pengujian. */
    public static ?Closure $dns = null;

    /** Null bila tidak mengaku mesin pencari; DNS tidak ditanya untuk pengunjung biasa. */
    public static function status(?string $ip, ?string $agen): ?string
    {
        return $ip && preg_match(self::MENGAKU, (string) $agen) ? self::periksa($ip)[0] : null;
    }

    /** "Google" atau "Bing" bila IP ini memang crawlernya. */
    public static function mesin(string $ip): ?string
    {
        return self::periksa($ip)[1];
    }

    /**
     * Untuk daftar: yang sudah diketahui, ditambah beberapa yang baru selama waktunya cukup.
     *
     * @param iterable<array{0:string,1:string}> $daftar pasangan IP dan nama programnya
     * @return array<string,string> IP => asli atau palsu
     */
    public static function banyak(iterable $daftar, int $baru = 5): array
    {
        $hasil = [];
        $mulai = microtime(true);
        foreach ($daftar as [$ip, $agen]) {
            if (isset($hasil[$ip]) || !filter_var($ip, FILTER_VALIDATE_IP) || !preg_match(self::MENGAKU, $agen)) {
                continue;
            }
            if (!Cache::has(self::kunci($ip)) && ($baru-- < 1 || microtime(true) - $mulai > self::DETIK)) {
                continue;
            }
            if (($s = self::periksa($ip)[0]) !== self::RAGU) {
                $hasil[$ip] = $s;
            }
        }

        return $hasil;
    }

    private static function kunci(string $ip): string
    {
        return 'mesin_pencari_' . md5($ip);
    }

    /** @return array{0:string,1:?string} */
    private static function periksa(string $ip): array
    {
        $ada = Cache::get(self::kunci($ip));
        if (is_array($ada)) {
            return $ada;
        }
        $hasil = self::tanya($ip);
        Cache::put(self::kunci($ip), $hasil, match ($hasil[0]) { self::ASLI => now()->addDay(), self::PALSU => now()->addHours(6), default => now()->addMinutes(5) });

        return $hasil;
    }

    /** @return array{0:string,1:?string} */
    private static function tanya(string $ip): array
    {
        $biner = @inet_pton($ip);
        if ($biner === false || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return [self::PALSU, null];
        }
        $v6 = strlen($biner) === 16;
        $balik = $v6 ? implode('.', array_reverse(str_split(bin2hex($biner)))) . '.ip6.arpa' : implode('.', array_reverse(explode('.', $ip))) . '.in-addr.arpa';
        $nama = self::catatan($balik, DNS_PTR);
        if ($nama === null) {
            return [self::RAGU, null];
        }
        foreach (array_slice($nama, 0, 5) as $n) {
            $n = strtolower(rtrim((string) ($n['target'] ?? ''), '.'));
            // Sebagian router menjawab dengan alamat yang ditanyakan itu sendiri
            if ($n === $balik) {
                return [self::RAGU, null];
            }
            foreach (self::MILIK as $akhir => $mesin) {
                if (!str_ends_with($n, $akhir)) {
                    continue;
                }
                $maju = self::catatan($n, $v6 ? DNS_AAAA : DNS_A);
                if ($maju === null) {
                    return [self::RAGU, null];
                }
                foreach ($maju as $m) {
                    if (@inet_pton((string) ($m[$v6 ? 'ipv6' : 'ip'] ?? '')) === $biner) {
                        return [self::ASLI, $mesin];
                    }
                }
            }
        }

        return [self::PALSU, null];
    }

    /** Null bila DNS gagal menjawab, kosong bila memang tidak ada catatannya. */
    private static function catatan(string $nama, int $jenis): ?array
    {
        if (!self::$dns && !function_exists('dns_get_record')) {
            return null;
        }
        $hasil = self::$dns ? (self::$dns)($nama, $jenis) : @dns_get_record($nama, $jenis);

        return is_array($hasil) ? $hasil : null;
    }
}
