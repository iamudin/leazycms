<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Cache;

/** Perkiraan lokasi dari alamat IP. Hanya petunjuk: jaringan seluler sering tercatat di kota penyedianya, bukan kota pemakainya. */
class IpLocation
{
    /** Waktu paling lama menunggu layanan luar dalam satu permintaan. Sisanya dicari pada permintaan berikutnya. */
    private const DETIK = 5;

    /**
     * @param iterable<string|null> $ips
     * @return array<string, array{teks:string, negara:string, lat:?float, lon:?float}> hanya IP yang sudah diketahui
     */
    public static function banyak(iterable $ips, int $baru = 5): array
    {
        $hasil = [];
        $mulai = microtime(true);
        foreach (collect($ips)->filter(fn ($ip) => is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP))->unique() as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                $hasil[$ip] = ['teks' => 'Jaringan lokal', 'negara' => '', 'lat' => null, 'lon' => null];
                continue;
            }
            $isi = self::tersimpan($ip);
            if ($isi === null) {
                if ($baru < 1 || microtime(true) - $mulai > self::DETIK) {
                    continue;
                }
                $baru--;
                $isi = get_ip_info($ip);
            }
            if ($isi && ($teks = self::teks($isi)) !== '') {
                $hasil[$ip] = ['teks' => $teks, 'negara' => strtolower((string) ($isi['countryCode'] ?? '')), 'lat' => isset($isi['lat']) ? (float) $isi['lat'] : null, 'lon' => isset($isi['lon']) ? (float) $isi['lon'] : null];
            }
        }

        return $hasil;
    }

    /** Lokasi yang sudah disimpan. Simpanan dari versi lama memuat objek yang tidak bisa dibaca lagi di Laravel 13, jadi dianggap belum ada. */
    public static function tersimpan(string $ip): ?array
    {
        $isi = Cache::get('ip_location_' . $ip);

        return is_array($isi) && !array_filter($isi, fn ($v) => $v !== null && !is_scalar($v)) ? $isi : null;
    }

    public static function satu(?string $ip): ?array
    {
        return $ip ? self::banyak([$ip], 1)[$ip] ?? null : null;
    }

    private static function teks(array $isi): string
    {
        $bagian = [$isi['city'] ?? null, $isi['region'] ?? null, strtolower((string) ($isi['countryCode'] ?? '')) === 'id' ? null : ($isi['country'] ?? null)];
        $bagian = array_values(array_unique(array_filter(array_map(fn ($b) => is_string($b) ? trim($b) : '', $bagian))));

        return $bagian ? implode(', ', $bagian) : (string) ($isi['country'] ?? '');
    }

    /** Jarak lurus dalam kilometer. */
    public static function jarak(float $lat1, float $lon1, float $lat2, float $lon2): int
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lon2 - $lon1) / 2) ** 2;

        return (int) round(12742 * asin(min(1, sqrt($a))));
    }
}
