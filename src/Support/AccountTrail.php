<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Notification;

/**
 * Jejak perubahan akun dan hak akses: reset password, ganti password, email, username, peran, dan izin.
 * Dicatat sebagai jenis log tersendiri beserta lokasi perangkat bila dibagikan, dan admin diberi tahu bila polanya mencurigakan.
 */
class AccountTrail
{
    /** perihal => kalimat. Tidak memuat isian yang diketik, karena bisa berisi password. */
    public const PERIHAL = [
        'minta_sandi' => 'Meminta reset password', 'reset_sandi' => 'Mengganti password lewat tautan reset', 'sandi' => 'Mengganti password', 'minta_email' => 'Meminta ganti email', 'email' => 'Mengganti email',
        'username' => 'Mengganti username', 'level' => 'Mengganti peran', 'status' => 'Mengubah status akun', 'tambah' => 'Menambah akun', 'hapus' => 'Menghapus akun', 'izin' => 'Mengubah hak akses', 'blokir' => 'Mengubah blokir akun',
    ];

    /** Kolom akun yang menentukan siapa bisa masuk dan sampai mana => perihalnya. */
    public const KOLOM = ['password' => 'sandi', 'email' => 'email', 'username' => 'username', 'level' => 'level', 'status' => 'status'];

    /** Rute yang selalu mengubah akses, walaupun tidak ada data akun yang tersimpan. */
    private const RUTE = ['user.store' => 'tambah', 'user.destroy' => 'hapus', 'user.status' => 'status', 'role.update' => 'izin', 'role.tambah' => 'izin', 'role.hapus' => 'izin', 'tenant.blokir' => 'blokir'];

    private const TANDA = 'lz_jejak_akun';

    private const MINTA = 3;

    private const MINTA_IP = 5;

    private const GAGAL = 5;

    /** Dipanggil halaman di luar panel, misalnya dasbor pelanggan. $akun: baris tabel users, null bila tidak ditemukan. */
    public static function tandai(Request $request, string $perihal, ?object $akun = null, ?int $tenant = null): void
    {
        if (isset(self::PERIHAL[$perihal])) {
            $request->attributes->set(self::TANDA, ['perihal' => [$perihal], 'akun' => $akun ? ['id' => (int) $akun->id, 'username' => (string) $akun->username] : null, 'tenant' => $tenant ?? (((int) ($akun->tenant_id ?? 0)) ?: null)]);
        }
    }

    /**
     * @param array<int,string> $kolom kolom akun yang berubah selama permintaan ini
     * @return ?array{perihal:array<int,string>,akun:?array,tenant:?int} null bila bukan perubahan akun
     */
    public static function kenali(Request $request, string $rute, array $kolom, ?object $akun): ?array
    {
        if ($ada = $request->attributes->get(self::TANDA)) {
            return $ada;
        }
        $perihal = array_values(array_intersect_key(self::KOLOM, array_flip($kolom)));
        if (!$perihal) {
            $perihal = isset(self::RUTE[$rute]) ? [self::RUTE[$rute]] : ($rute === 'user.account' && $request->input('bagian') === 'sandi' ? ['sandi'] : []);
        }

        return $perihal ? ['perihal' => $perihal, 'akun' => $akun ? ['id' => (int) $akun->getKey(), 'username' => (string) $akun->username] : null, 'tenant' => $akun && $akun->tenant_id ? (int) $akun->tenant_id : null] : null;
    }

    public static function kalimat(array $perihal): string
    {
        $teks = array_values(array_filter(array_map(fn ($p) => self::PERIHAL[$p] ?? null, $perihal)));
        $lanjut = array_map(fn ($t) => preg_replace('/^Meng\w+ /', '', $t), array_slice($teks, 1));

        return ($teks[0] ?? '') . ($lanjut ? (count($lanjut) > 1 ? ', ' . implode(', ', array_slice($lanjut, 0, -1)) : '') . ' dan ' . end($lanjut) : '');
    }

    /** @return array{lat:float,lon:float,akurasi:int}|string|null lokasi perangkat, atau keterangan kenapa tidak ada */
    public static function gps(Request $request, bool $diminta): array|string|null
    {
        $isi = $request->input('lokasi_akun');

        return SignupOrigin::dariForm($isi) ?? match ($isi) {
            'ditolak' => 'Tidak diizinkan', 'gagal' => 'Tidak ditemukan', default => $diminta ? 'Tidak dikirim' : null,
        };
    }

    /** Dijalankan setelah halaman terkirim, karena mencari lokasi IP bisa lambat. */
    public static function awasi(array $jejak, string $ip, bool $gagal): void
    {
        app()->terminating(fn () => rescue(fn () => self::periksa($jejak, $ip, $gagal)));
    }

    private static function periksa(array $jejak, string $ip, bool $gagal): void
    {
        $akun = $jejak['akun'];
        $perihal = $jejak['perihal'][0] ?? '';
        $letak = fn () => ($l = IpLocation::satu($ip)) ? " ({$l['teks']})" : '';
        $hitung = fn (string $kunci) => RateLimiter::hit('jejak_akun|' . $kunci, 3600);
        if ($perihal === 'minta_sandi') {
            $dariIp = $hitung('ip|' . $ip);
            $untuk = $akun ? $hitung('minta|' . $akun['id']) : 0;
            if ($untuk >= self::MINTA) {
                self::kabari('minta|' . $akun['id'], 'Reset password diminta berulang', "$untuk kali dalam satu jam untuk akun {$akun['username']}" . self::situs($jejak['tenant']) . ", terakhir dari IP $ip" . $letak() . '.', $ip);
            } elseif ($dariIp >= self::MINTA_IP) {
                self::kabari('ip|' . $ip, 'Satu alamat meminta banyak reset password', "$dariIp permintaan dalam satu jam dari IP $ip" . $letak() . '.', $ip);
            }

            return;
        }
        if ($gagal) {
            $n = $akun ? $hitung('gagal|' . $akun['id']) : 0;
            if ($n >= self::GAGAL) {
                self::kabari('gagal|' . $akun['id'], 'Percobaan mengubah akun gagal berulang', "$n kali dalam satu jam pada akun {$akun['username']}" . self::situs($jejak['tenant']) . ", terakhir dari IP $ip" . $letak() . '.', $ip);
            }

            return;
        }
        if (array_intersect($jejak['perihal'], ['reset_sandi', 'sandi', 'email', 'username', 'level', 'izin', 'tambah']) && ($l = IpLocation::satu($ip)) && $l['negara'] !== '' && $l['negara'] !== self::negara($jejak['tenant'])) {
            self::kabari('negara|' . ($akun['id'] ?? 0) . '|' . $l['negara'], 'Akun diubah dari negara lain', self::kalimat($jejak['perihal']) . ($akun ? " pada akun {$akun['username']}" : '') . self::situs($jejak['tenant']) . " dari IP $ip ({$l['teks']}).", $ip);
        }
    }

    /** Negara saat websitenya didaftarkan, Indonesia bila tidak tercatat. */
    public static function negara(?int $tenant): string
    {
        return ($tenant ? SignupOrigin::untuk([$tenant], 1)[$tenant]['lokasi']['negara'] ?? '' : '') ?: 'id';
    }

    private static function situs(?int $tenant): string
    {
        $nama = config('modules.multisite_enabled') && $tenant ? DB::table('tenants')->where('id', $tenant)->value('domain') : null;

        return $nama ? " di $nama" : '';
    }

    /** Ke admin website utama, paling sering sekali dalam enam jam untuk kejadian yang sama. */
    private static function kabari(string $kunci, string $judul, string $pesan, string $ip): void
    {
        if (Cache::add('jejak_akun_kabar|' . $kunci, 1, 6 * 3600)) {
            $jalur = admin_path() . '/logs?' . http_build_query(['hari' => 'semua', 'status' => 'akun', 'cari' => $ip]);
            Notification::create(['title' => $judul, 'message' => Str::limit(strip_tags($pesan), 250), 'type' => 'keamanan', 'url' => config('modules.multisite_enabled') ? main_domain($jalur) : url($jalur), 'is_read' => false, 'user_id' => null]);
        }
    }
}
