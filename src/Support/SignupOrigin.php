<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\DB;

/**
 * Asal pendaftar website: IP, perkiraan lokasinya, dan lokasi perangkat bila pendaftar membagikannya.
 * Lokasi perangkat dikirim oleh browser pendaftar sendiri, jadi keduanya petunjuk untuk admin, bukan bukti.
 */
class SignupOrigin
{
    public const OPSI = ['reg_ip_address', 'reg_lokasi_ip', 'reg_lokasi_gps'];

    /** Isian "lintang,bujur,ketelitian" dari formulir. Yang tidak masuk akal dianggap tidak dibagikan. */
    public static function dariForm(mixed $teks): ?array
    {
        if (!is_string($teks) || !preg_match('/^(-?\d{1,2}(?:\.\d{1,10})?),(-?\d{1,3}(?:\.\d{1,10})?),(\d{1,7})(?:\.\d+)?$/D', $teks, $c) || abs($c[1]) > 90 || abs($c[2]) > 180) {
            return null;
        }

        return ['lat' => round((float) $c[1], 5), 'lon' => round((float) $c[2], 5), 'akurasi' => (int) $c[3]];
    }

    public static function peta(array $gps): string
    {
        return 'https://www.google.com/maps?q=' . (float) $gps['lat'] . ',' . (float) $gps['lon'];
    }

    public static function simpan(int $tenant, ?string $ip, ?array $gps): void
    {
        $tulis = fn (string $nama, array $isi) => DB::table('options')->updateOrInsert(['tenant_id' => $tenant, 'name' => $nama], ['value' => json_encode($isi, JSON_UNESCAPED_UNICODE), 'autoload' => 0]);
        if ($gps) {
            $tulis('reg_lokasi_gps', $gps);
        }
        // Layanan lokasi bisa lambat, jadi dicari setelah pendaftar menerima jawabannya
        app()->terminating(fn () => rescue(function () use ($tulis, $ip) {
            if ($lokasi = IpLocation::satu($ip)) {
                $tulis('reg_lokasi_ip', $lokasi);
            }
        }));
    }

    /**
     * @param array<int, array<string, mixed>> $opsi nomor tenant => opsi miliknya
     * @return array<int, array{ip:?string, lokasi:?array, gps:?array, jarak:?int, peta:?string}>
     */
    public static function banyak(array $opsi, int $baru = 5): array
    {
        $baca = fn ($o, $n) => is_array($isi = json_decode((string) ($o[$n] ?? ''), true)) ? $isi : null;
        $cari = IpLocation::banyak(array_map(fn ($o) => $baca($o, 'reg_lokasi_ip') ? null : ($o['reg_ip_address'] ?? null), $opsi), $baru);

        return array_map(function ($o) use ($baca, $cari) {
            $ip = ($o['reg_ip_address'] ?? '') ?: null;
            $lokasi = $baca($o, 'reg_lokasi_ip') ?? ($ip ? $cari[$ip] ?? null : null);
            $gps = $baca($o, 'reg_lokasi_gps');
            $gps = isset($gps['lat'], $gps['lon']) ? ['lat' => (float) $gps['lat'], 'lon' => (float) $gps['lon'], 'akurasi' => (int) ($gps['akurasi'] ?? 0)] : null;

            return [
                'ip' => $ip, 'lokasi' => $lokasi, 'gps' => $gps,
                'jarak' => $gps && isset($lokasi['lat'], $lokasi['lon']) ? IpLocation::jarak($gps['lat'], $gps['lon'], (float) $lokasi['lat'], (float) $lokasi['lon']) : null,
                'peta' => $gps ? self::peta($gps) : null,
            ];
        }, $opsi);
    }

    /** @param array<int> $tenant */
    public static function untuk(array $tenant, int $baru = 5): array
    {
        $opsi = array_fill_keys($tenant, []);
        foreach (DB::table('options')->whereIn('tenant_id', $tenant)->whereIn('name', self::OPSI)->get(['tenant_id', 'name', 'value']) as $o) {
            $opsi[$o->tenant_id][$o->name] = $o->value;
        }

        return self::banyak($opsi, $baru);
    }
}
