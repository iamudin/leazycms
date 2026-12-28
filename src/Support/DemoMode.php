<?php

namespace Leazycms\Web\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Leazycms\FLC\Models\Comment;
use Leazycms\FLC\Models\File;
use Leazycms\Web\Models\Notification;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\User;

/**
 * Akun demo sebuah tenant (opsi `akun_demo`, hanya diatur domain utama).
 *
 * Selama menyala, data lama tenant itu terkunci. Konten, berkas, dan komentar baru dicatat di tabel demo_items beserta
 * sesi pembuatnya: hanya terlihat oleh sesi itu, lalu dihapus permanen setelah waktunya habis.
 */
class DemoMode
{
    public const TABEL = 'demo_items';
    public const MENIT = [5, 15, 30];
    public const MENIT_BAWAAN = 15;
    public const BATAS = ['post' => 10, 'file' => 8, 'comment' => 5];
    public const BATAS_TENANT = 400;
    public const MAKS_KB = 2048;
    public const TERKUNCI = 'Data contoh di website demo tidak bisa diubah. Silakan tambah data baru untuk mencoba.';

    /** Panel sedang melayani pengunjung demo, jadi perubahan pada data lama ditolak sampai ke tingkat model. */
    private static bool $menjaga = false;
    /** Pembersih harus bisa melihat dan menghapus semuanya. */
    private static bool $bebas = false;

    private static function opsi(string $nama): ?string
    {
        // Tidak memakai get_option(): opsi yang kosong tidak boleh mewarisi nilai website utama
        return app()->bound('tenant.options') ? (app('tenant.options')[$nama] ?? null) : null;
    }

    public static function aktif(): bool
    {
        return !self::$bebas && config('modules.multisite_enabled') && app()->has('tenant') && tenant() && !is_main_domain() && self::opsi('akun_demo') === '1';
    }

    public static function menit(): int
    {
        $menit = (int) self::opsi('demo_menit');

        return in_array($menit, self::MENIT, true) ? $menit : self::MENIT_BAWAAN;
    }

    /** Pengenal pembuat data. Bukan ID sesi, karena ID sesi berganti saat masuk. */
    public static function sesi(bool $buat = false): string
    {
        $request = request();
        if (!$request->hasSession()) {
            return '-';
        }
        $kunci = $request->session()->get('demo_sesi');
        if (!is_string($kunci) && $buat) {
            $request->session()->put('demo_sesi', $kunci = Str::random(40));
        }

        return is_string($kunci) ? $kunci : '-';
    }

    /** Pasang penyaring dan penjaga pada model. Semuanya diam bila mode demo tidak menyala. */
    public static function pasang(): void
    {
        foreach (self::model() as $jenis => $model) {
            $model::addGlobalScope('demo', fn (Builder $kueri) => self::aktif() ? self::saring($kueri, $jenis) : null);
            // Jangan sampai mengembalikan false: Eloquent menganggapnya sebagai pembatalan
            $model::creating(fn () => self::aktif() ? self::periksaJatah($jenis) : null);
            $model::created(fn (Model $m) => self::aktif() ? self::catat($jenis, $m->getKey()) : null);
        }
        // Pemberitahuan lama bisa memuat nama pengirim formulir, dan yang baru berasal dari pengunjung lain
        Notification::addGlobalScope('demo', fn (Builder $kueri) => self::aktif() && $kueri->whereRaw('1 = 0'));
        Notification::creating(fn () => self::aktif() ? false : null);

        $jaga = function (string $peristiwa, array $isi) {
            $m = $isi[0] ?? null;
            if (!self::$menjaga || self::$bebas || !$m instanceof Model) {
                return;
            }
            $jenis = array_search(get_class($m), self::model(), true);
            $boleh = str_starts_with($peristiwa, 'eloquent.creating') ? in_array($jenis, ['post', 'file'], true) || $m instanceof Notification
                : $jenis && self::milikSaya($jenis, $m->getKey());
            if (!$boleh) {
                self::tolak($jenis ? self::TERKUNCI : 'Di website demo, yang bisa ditambah hanya konten dan gambar.');
            }
        };
        foreach (['creating', 'updating', 'deleting', 'restoring'] as $peristiwa) {
            Event::listen("eloquent.$peristiwa: *", $jaga);
        }
    }

    /** @return array<string,class-string<Model>> */
    private static function model(): array
    {
        return ['post' => Post::class, 'file' => File::class, 'comment' => Comment::class];
    }

    /** Data sementara hanya untuk pembuatnya, dan hilang tepat waktu walaupun pembersihnya belum berjalan. */
    private static function saring(Builder $kueri, string $jenis): void
    {
        $kunci = $kueri->getModel()->getQualifiedKeyName();
        $kueri->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from(self::TABEL . ' as dmo')
            ->where('dmo.jenis', $jenis)->whereColumn('dmo.item_id', $kunci)
            ->where(fn ($q) => $q->where('dmo.sesi', '!=', self::sesi())->orWhere('dmo.expires_at', '<=', now())));
    }

    private static function milik()
    {
        return DB::table(self::TABEL)->where('tenant_id', tenant()->id)->where('sesi', self::sesi())->where('expires_at', '>', now());
    }

    public static function milikSaya(string $jenis, $id): bool
    {
        return is_numeric($id) && self::milik()->where('jenis', $jenis)->where('item_id', (int) $id)->exists();
    }

    public static function periksaJatah(string $jenis, int $tambahan = 1): void
    {
        if (self::milik()->where('jenis', $jenis)->count() + $tambahan > self::BATAS[$jenis]) {
            self::tolak(['post' => 'Di website demo, konten baru dibatasi ' . self::BATAS['post'] . '. Hapus salah satu buatan Anda, atau tunggu sampai terhapus sendiri.',
                'file' => 'Di website demo, berkas baru dibatasi ' . self::BATAS['file'] . '.', 'comment' => 'Di website demo, komentar dibatasi ' . self::BATAS['comment'] . '.'][$jenis]);
        }
        if (DB::table(self::TABEL)->where('tenant_id', tenant()->id)->count() + $tambahan > self::BATAS_TENANT) {
            self::tolak('Website demo sedang ramai dicoba. Silakan coba lagi beberapa menit lagi.');
        }
    }

    public static function catat(string $jenis, $id): void
    {
        DB::table(self::TABEL)->updateOrInsert(['jenis' => $jenis, 'item_id' => $id], [
            'tenant_id' => tenant()->id, 'sesi' => self::sesi(true), 'expires_at' => now()->addMinutes(self::menit()), 'created_at' => now(),
        ]);
    }

    /** Waktu hapus dihitung dari penyimpanan terakhir, supaya tulisan yang sedang dikerjakan tidak hilang di tengah jalan. */
    public static function perpanjang(): void
    {
        self::milik()->update(['expires_at' => now()->addMinutes(self::menit())]);
    }

    /** Sisa detik sampai data buatan pengunjung ini terhapus, atau null bila belum membuat apa pun. */
    public static function sisaDetik(): ?int
    {
        $waktu = self::milik()->min('expires_at');

        return $waktu ? max(0, (int) now()->diffInSeconds($waktu, false)) : null;
    }

    /** Halaman publik milik sesi yang punya data sementara tidak boleh masuk ke cache bersama. */
    public static function lewatiCache(): bool
    {
        return self::aktif() && self::sesi() !== '-';
    }

    public static function menjaga(callable $kerja)
    {
        self::$menjaga = true;
        try {
            return $kerja();
        } finally {
            self::$menjaga = false;
        }
    }

    public static function tolak(string $pesan): never
    {
        $request = request();
        // 422 dengan "errors" sudah ditampilkan semua formulir panel sebagai pesan, bukan sebagai galat
        throw new HttpResponseException($request->expectsJson() || ($request->ajax() && !$request->isMethod('GET'))
            ? response()->json(['status' => 'error', 'success' => false, 'message' => $pesan, 'errors' => ['demo' => [$pesan]]], 422)
            : ($request->is(admin_path() . '/*') ? to_route('panel.dashboard') : back())->with('danger', $pesan)->with('error', $pesan));
    }

    /** Tujuan tombol "Buat website saya", diisi domain utama di form tenant. Kosong berarti tombolnya tidak tampil. */
    public static function alamatDaftar(): ?string
    {
        $alamat = (string) self::opsi('demo_tautan');

        if (!preg_match('#^https?://#i', $alamat)) {
            return null;
        }
        // Template website demo ini ikut dikirim, supaya langsung terpilih di halaman pendaftaran
        [$alamat, $jangkar] = array_pad(explode('#', $alamat, 2), 2, null);
        $tema = (string) template();

        return $alamat . ($tema === '' ? '' : (str_contains($alamat, '?') ? '&' : '?') . 'theme=' . rawurlencode($tema)) . ($jangkar === null ? '' : '#' . $jangkar);
    }

    /** Isian awal tautan itu: halaman pendaftaran di domain utama, bila platformnya punya. */
    public static function tautanBawaan(): string
    {
        return collect(config('modules.custom_web_route', []))->contains(fn ($r) => trim($r['path'] ?? '', '/') === 'register') ? url('register') : '';
    }

    public static function akun(): ?User
    {
        return User::where('level', 'admin')->where('status', 'active')->where('tenant_id', tenant()->id)->oldest('id')->first();
    }

    public static function siap(): bool
    {
        return Schema::hasTable(self::TABEL);
    }

    /**
     * Hapus permanen data yang waktunya habis, atau semuanya untuk satu tenant saat mode demonya dimatikan.
     *
     * @return int jumlah yang dihapus
     */
    public static function bersihkan(?int $tenant = null, bool $semua = false, int $batas = 1000): int
    {
        $jumlah = 0;
        $semula = self::$bebas;
        self::$bebas = true;
        try {
            // Berkas dan komentar lebih dulu, supaya tidak ikut diproses dua kali bersama kontennya
            $baris = DB::table(self::TABEL)->when($tenant, fn ($q) => $q->where('tenant_id', $tenant))->when(!$semua, fn ($q) => $q->where('expires_at', '<=', now()))
                ->orderByRaw("CASE jenis WHEN 'post' THEN 1 ELSE 0 END")->orderBy('id')->limit($batas)->get();
            foreach ($baris as $b) {
                try {
                    self::hapus($b->jenis, (int) $b->item_id);
                    DB::table(self::TABEL)->where('id', $b->id)->delete();
                    $jumlah++;
                } catch (\Throwable $e) {
                    // Catatannya dibiarkan: datanya tetap tersembunyi dan dicoba lagi berikutnya
                    Log::warning("Data demo {$b->jenis} {$b->item_id} gagal dihapus: " . $e->getMessage());
                }
            }
        } finally {
            self::$bebas = $semula;
        }

        return $jumlah;
    }

    private static function hapus(string $jenis, int $id): void
    {
        $m = (self::model()[$jenis] ?? throw new \RuntimeException('jenis tidak dikenal'))::withoutGlobalScopes()->find($id);
        if ($m instanceof File) {
            $m->deleteFile();
        } elseif ($m instanceof Post) {
            // Gambarnya bisa saja dipilih dari media contoh. Kolomnya dikosongkan supaya berkas contoh tidak ikut terhapus.
            DB::table('posts')->where('id', $id)->update(['media' => null]);
            $m->media = null;
            $m->forceDelete();
        } elseif ($m) {
            $m->forceDelete();
        }
    }
}
