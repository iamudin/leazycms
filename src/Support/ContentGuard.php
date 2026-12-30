<?php

namespace Leazycms\Web\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Notification;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\User;

/**
 * Menahan konten yang tampak mempromosikan judi atau barang ilegal sebelum terbit. Yang diperiksa hanya konten
 * berstatus publish; draf tidak tampil di website, jadi tidak pernah dihalangi. Keputusan ada di admin utama.
 */
class ContentGuard
{
    public const TABEL = 'content_reviews';

    public const MENUNGGU = 'menunggu';

    public const DICEGAH = 'dicegah';

    public const TEMUAN = 'temuan';

    public const DISETUJUI = 'disetujui';

    public const DITOLAK = 'ditolak';

    private const MAKS_PEMBERITAHUAN = 6;

    public const OPSI = ['konten_periksa', 'konten_tautan_baru', 'konten_situs_aman', 'konten_kata'];

    /** Tabelnya baru ada setelah migrasi dijalankan. Sebelum itu tidak ada yang ditahan, karena belum bisa disetujui. */
    public static function siap(): bool
    {
        return (bool) rescue(function () {
            if (Cache::get('konten_tabel_ada')) {
                return true;
            }
            $ada = Schema::hasTable(self::TABEL);
            if ($ada) {
                Cache::put('konten_tabel_ada', true, 86400);
            }

            return $ada;
        }, false, false);
    }

    /** Pengaturan selalu milik website utama, jadi tenant tidak bisa mematikannya lewat pengaturannya sendiri. */
    public static function opsi(): array
    {
        $baca = DB::table('options')->whereIn('name', self::OPSI)
            ->when(config('modules.multisite_enabled'), fn ($q) => $q->where('tenant_id', self::tenantUtama()))->pluck('value', 'name');

        return [
            'periksa' => ($baca['konten_periksa'] ?? 'Y') !== 'N',
            'tautan_baru' => ($baca['konten_tautan_baru'] ?? 'N') === 'Y',
            'situs' => self::baris((string) ($baca['konten_situs_aman'] ?? '')),
            'kata' => self::baris((string) ($baca['konten_kata'] ?? '')),
        ];
    }

    public static function tenantUtama(): ?int
    {
        return config('modules.multisite_enabled') ? DB::table('tenants')->where('domain', parse_url(config('app.url'), PHP_URL_HOST))->value('id') : null;
    }

    /** @return array<int, string> */
    public static function baris(string $isi): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,]+/', mb_strtolower($isi))))));
    }

    /** Admin yang boleh memutuskan: admin di single site, admin website utama di multisite. */
    public static function bolehMemutuskan(?User $user): bool
    {
        return $user && $user->isAdmin() && is_main_domain();
    }

    /** Dipanggil sebelum konten disimpan. Yang mencurigakan tetap tersimpan, tetapi sebagai draf. */
    public static function sebelumSimpan(Post $post): void
    {
        $post->pemeriksaan = null;
        if ($post->status !== 'publish' || !self::perluDiperiksa($post) || !($hasil = self::nilai($post))) {
            return;
        }
        $post->pemeriksaan = $hasil;
        if ($hasil['alasan']) {
            $post->status = 'draft';
        }
    }

    public static function sesudahSimpan(Post $post): void
    {
        if ($hasil = $post->pemeriksaan) {
            $hasil['alasan'] ? self::catat($post, $hasil['alasan'], self::MENUNGGU, $hasil['baris']) : self::bersihkan($hasil['baris']);
        }
    }

    /**
     * Konten yang tidak boleh ikut diterbitkan pada tindakan massal. Alasannya langsung dicatat.
     *
     * @param  iterable<Post>  $daftar
     * @return array<int, int> id konten
     */
    public static function ditahan(iterable $daftar): array
    {
        $tahan = [];
        foreach ($daftar as $post) {
            $calon = (clone $post)->forceFill(['status' => 'publish', 'deleted_at' => null]);
            self::sebelumSimpan($calon);
            self::sesudahSimpan($calon);
            if (self::pesanTahan($calon)) {
                $tahan[] = (int) $post->id;
            }
        }

        return $tahan;
    }

    /**
     * Pesan penolakan bila isi baru ini jelas mengarah ke situs judi atau sudah pernah ditolak. Dipakai formulir,
     * supaya konten yang sedang terbit tidak ikut turun hanya karena perubahan yang ditolak.
     */
    public static function cegah(Post $isiBaru): ?string
    {
        if ($isiBaru->status !== 'publish' || !self::perluDiperiksa($isiBaru) || !($hasil = self::nilai($isiBaru)) || !$hasil['alasan']) {
            return null;
        }
        if ($hasil['pernah']) {
            return 'Konten ini sudah ditolak ' . self::sebutanAdmin() . '. Ubah dulu isinya: ' . self::ringkas($hasil['alasan']) . '. Anda masih bisa menyimpannya sebagai draf.';
        }
        if (!in_array(ContentScanner::TOLAK, array_column($hasil['alasan'], 'tingkat'), true)) {
            return null;
        }
        self::catat($isiBaru, $hasil['alasan'], self::DICEGAH, $hasil['baris']);

        return 'Tidak bisa diterbitkan. ' . self::ringkas($hasil['alasan']) . '. ' . (self::bolehMemutuskan(Auth::user())
            ? 'Bila ini keliru, izinkan di menu Pemeriksaan Konten.' : 'Bila ini keliru, hubungi ' . self::sebutanAdmin() . '.');
    }

    /** Pesan untuk pengguna setelah kontennya ditahan, atau null bila tidak ditahan. */
    public static function pesanTahan(Post $post): ?string
    {
        return empty($post->pemeriksaan['alasan']) ? null : self::kalimatTahan($post->pemeriksaan['alasan']);
    }

    /** Keterangan di halaman edit: sedang menunggu atau sudah ditolak. */
    public static function keterangan(Post $post): ?array
    {
        if (!$post->exists || $post->status === 'publish' || !self::siap()) {
            return null;
        }
        $b = DB::table(self::TABEL)->where('post_id', $post->id)->whereIn('keadaan', [self::MENUNGGU, self::DITOLAK])->first();

        return $b ? ['ditolak' => $b->keadaan === self::DITOLAK, 'teks' => $b->keadaan === self::DITOLAK
            ? 'Tidak disetujui ' . self::sebutanAdmin() . '. Ubah dulu isinya sebelum diterbitkan lagi: ' . self::ringkas(self::json($b->alasan)) . '.'
            : self::kalimatTahan(self::json($b->alasan))] : null;
    }

    private static function kalimatTahan(array $alasan): string
    {
        return 'Belum terbit, disimpan sebagai draf untuk diperiksa dulu. ' . self::ringkas($alasan) . '. ' . (self::bolehMemutuskan(Auth::user())
            ? 'Bila isinya benar, terbitkan di menu Pemeriksaan Konten.' : ucfirst(self::sebutanAdmin()) . ' sudah diberi tahu.');
    }

    private static function sebutanAdmin(): string
    {
        return config('modules.multisite_enabled') ? 'admin utama' : 'admin';
    }

    public static function ringkas(array $alasan): string
    {
        $teks = array_column($alasan, 'teks');

        return implode('; ', array_slice($teks, 0, 3)) . (count($teks) > 3 ? '; dan ' . (count($teks) - 3) . ' lainnya' : '');
    }

    /** Hanya bila isinya berubah atau baru akan tampil, jadi menyematkan atau mengurutkan konten tidak memicu pemeriksaan. */
    private static function perluDiperiksa(Post $post): bool
    {
        return (!$post->exists || $post->isDirty([...ContentScanner::KOLOM, 'status', 'deleted_at']))
            && (!app()->runningInConsole() || app()->runningUnitTests()) && self::siap();
    }

    /** @return array{alasan: array, baris: ?object, pernah: bool}|null null bila pemeriksaan dimatikan */
    private static function nilai(Post $post): ?array
    {
        $opsi = self::opsi();
        if (!$opsi['periksa']) {
            return null;
        }
        $baris = $post->exists ? DB::table(self::TABEL)->where('post_id', $post->id)->first() : null;
        $alasan = self::alasan($post, $opsi, $baris, $opsi['tautan_baru']);

        return ['alasan' => $alasan, 'baris' => $baris, 'pernah' => $alasan && $baris?->keadaan === self::DITOLAK
            && !array_diff_key($alasan, array_flip(array_column(self::json($baris->alasan), 'kunci')))];
    }

    /** Yang mencurigakan dan belum diizinkan admin utama untuk konten ini. */
    private static function alasan(Post $post, array $opsi, ?object $baris, bool $tautanBaru): array
    {
        $aman = [...$opsi['situs'], ...self::situsSendiri($post)];
        $alasan = ContentScanner::nilai($post, $aman, $opsi['kata']);
        if ($tautanBaru) {
            foreach (ContentScanner::situsTujuan($post, $aman) as $host) {
                if (!self::pernahDipakai($post, $host)) {
                    $alasan['baru:' . $host] ??= ['kunci' => 'baru:' . $host, 'tingkat' => ContentScanner::TAHAN, 'teks' => 'Mengarah ke situs luar yang belum pernah dipakai: ' . $host];
                }
            }
        }

        return array_diff_key($alasan, array_flip(self::json($baris?->izin)));
    }

    private static function situsSendiri(Post $post): array
    {
        $domain = config('modules.multisite_enabled') && $post->tenant_id
            ? [DB::table('tenants')->where('id', $post->tenant_id)->value('domain'), DB::table('options')->where('tenant_id', $post->tenant_id)->where('name', 'parked_domain')->value('value')] : [];

        return array_values(array_filter(array_map(fn ($h) => preg_replace('/^www\./', '', strtolower((string) $h)),
            [...$domain, parse_url((string) config('app.url'), PHP_URL_HOST), app()->runningInConsole() ? null : request()->getHost()])));
    }

    private static function pernahDipakai(Post $post, string $host): bool
    {
        return Post::query()->withoutGlobalScope('tenant')->where('status', 'publish')->where('id', '!=', $post->id ?? 0)
            ->when(config('modules.multisite_enabled'), fn ($q) => $q->where('tenant_id', $post->tenant_id))
            ->where('redirect_to', 'like', '%' . addcslashes($host, '%_\\') . '%')->limit(20)->pluck('redirect_to')
            ->contains(fn ($a) => in_array($host, ContentScanner::hostDi((string) $a), true));
    }

    private static function catat(Post $post, array $alasan, string $keadaan, ?object $lama): void
    {
        if (DemoMode::aktif() || !$post->id) {
            return;
        }
        rescue(function () use ($post, $alasan, $keadaan, $lama) {
            $sama = $lama && $lama->keadaan === $keadaan && array_column(self::json($lama->alasan), 'kunci') === array_keys($alasan);
            DB::table(self::TABEL)->updateOrInsert(['post_id' => $post->id], [
                'tenant_id' => config('modules.multisite_enabled') ? $post->tenant_id : null, 'user_id' => Auth::id() ?? $post->user_id, 'keadaan' => $keadaan,
                'tingkat' => in_array(ContentScanner::TOLAK, array_column($alasan, 'tingkat'), true) ? ContentScanner::TOLAK : ContentScanner::TAHAN,
                'alasan' => json_encode(array_values($alasan), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE),
                'diputus_oleh' => null, 'diputus_at' => null, 'updated_at' => now(), 'created_at' => $lama->created_at ?? now(),
            ]);
            if (!$sama && $keadaan !== self::TEMUAN) {
                self::beriTahuAdmin($post, $alasan, $keadaan);
            }
        });
    }

    /** Isinya sudah bersih: yang tadinya menunggu tidak perlu diperiksa lagi. Izin yang pernah diberikan tetap disimpan. */
    private static function bersihkan(?object $baris): void
    {
        if (!$baris || $baris->keadaan === self::DISETUJUI) {
            return;
        }
        $q = DB::table(self::TABEL)->where('id', $baris->id);
        self::json($baris->izin) ? $q->update(['keadaan' => self::DISETUJUI, 'updated_at' => now()]) : $q->delete();
    }

    public static function lupakan(Post $post): void
    {
        if (self::siap()) {
            DB::table(self::TABEL)->where('post_id', $post->id)->delete();
        }
    }

    private static function beriTahuAdmin(Post $post, array $alasan, string $keadaan): void
    {
        // Akun yang dibobol bisa mengirim ratusan tulisan sekaligus; sisanya tetap terlihat di halamannya
        $kunci = 'konten_kabar:' . ($post->tenant_id ?? 0);
        if (RateLimiter::tooManyAttempts($kunci, self::MAKS_PEMBERITAHUAN)) {
            return;
        }
        RateLimiter::hit($kunci, 3600);
        $situs = config('modules.multisite_enabled') ? DB::table('tenants')->where('id', $post->tenant_id)->value('domain') : null;
        $oleh = Auth::user()?->name;
        Notification::create([
            'title' => $keadaan === self::DICEGAH ? 'Konten terlarang dicegah terbit' : 'Konten menunggu diperiksa',
            'message' => '“' . Str::limit(strip_tags((string) $post->title), 60) . '”' . ($oleh ? ' oleh ' . $oleh : '') . ($situs ? ' di ' . $situs : '') . '. ' . Str::limit(self::ringkas($alasan), 160),
            'type' => 'konten', 'url' => main_domain(admin_path() . '/pemeriksaan-konten' . ($keadaan === self::DICEGAH ? '?status=dicegah' : '')), 'is_read' => false, 'user_id' => null,
        ]);
    }

    // Halaman Pemeriksaan Konten

    public static function kueri(string $keadaan = ''): \Illuminate\Database\Query\Builder
    {
        return DB::table(self::TABEL . ' as r')->join('posts as p', 'p.id', '=', 'r.post_id')->whereNull('p.deleted_at')
            ->when($keadaan !== '', fn ($q) => $q->whereIn('r.keadaan', $keadaan === 'riwayat' ? [self::DISETUJUI, self::DITOLAK] : [$keadaan]));
    }

    public static function jumlahPerluDilihat(): int
    {
        return self::siap() ? (int) rescue(fn () => self::kueri()->whereIn('r.keadaan', [self::MENUNGGU, self::TEMUAN])->count(), 0, false) : 0;
    }

    /** Tanda isi yang dilihat admin. Bila konten diubah sesudahnya, persetujuan lama tidak berlaku untuk isi yang baru. */
    public static function cap(object $baris, Post $post): string
    {
        return substr(sha1($baris->keadaan . '|' . $baris->alasan . '|' . ContentScanner::sidik($post)), 0, 16);
    }

    /** @return string|null alasan gagal, atau null bila berhasil */
    public static function putuskan(int $id, string $cap, bool $setuju, User $oleh): ?string
    {
        $baris = DB::table(self::TABEL)->where('id', $id)->first();
        $post = $baris ? Post::withoutGlobalScope('tenant')->find($baris->post_id) : null;
        if (!$post) {
            return 'Kontennya sudah tidak ada.';
        }
        if (!hash_equals(self::cap($baris, $post), $cap)) {
            return 'Isinya baru saja berubah. Periksa lagi sebelum memutuskan.';
        }
        $dicegah = $baris->keadaan === self::DICEGAH;
        $terbit = $setuju && !$dicegah;
        if ($terbit && $post->type === 'banner' && $kurang = BannerPosition::kurang($post)) {
            return 'Banner belum lengkap: ' . lcfirst($kurang) . '.';
        }
        $izin = $setuju ? array_slice(array_values(array_unique([
            ...self::json($baris->izin), ...array_column(self::json($baris->alasan), 'kunci'),
            // Isi draf bisa bertambah sejak ditahan; semuanya sudah dilihat admin, dipastikan oleh cap di atas
            ...($dicegah ? [] : array_keys(self::alasan($post, self::opsi(), null, true))),
        ])), -200) : [];
        DB::table(self::TABEL)->where('id', $id)->update([
            'keadaan' => $setuju ? self::DISETUJUI : self::DITOLAK, 'izin' => json_encode($izin, JSON_UNESCAPED_UNICODE),
            'diputus_oleh' => $oleh->id, 'diputus_at' => now(), 'updated_at' => now(),
        ]);
        $status = $terbit ? 'publish' : ($setuju || $dicegah ? $post->status : 'draft');
        if ($status !== $post->status) {
            // Langsung ke tabel: menyimpan lewat model dari website utama bisa menganggap gambar milik tenant hilang
            DB::table('posts')->where('id', $post->id)->update(['status' => $status, 'updated_at' => now()]);
            Post::segarkanCache($post->type);
        }
        self::beriTahuPenulis($post, $setuju, $dicegah, $oleh);

        return null;
    }

    private static function beriTahuPenulis(Post $post, bool $setuju, bool $dicegah, User $oleh): void
    {
        if (!$post->user_id || (int) $post->user_id === (int) $oleh->id) {
            return;
        }
        rescue(function () use ($post, $setuju, $dicegah) {
            $domain = config('modules.multisite_enabled') ? DB::table('tenants')->where('id', $post->tenant_id)->value('domain') : null;
            $dasar = $domain ? (parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'https') . '://' . $domain . '/' : url('/') . '/';
            Notification::create([
                'title' => $setuju ? ($dicegah ? 'Konten diizinkan' : 'Konten disetujui dan sudah terbit') : 'Konten tidak disetujui',
                'message' => '“' . Str::limit(strip_tags((string) $post->title), 80) . '”' . ($setuju ? ($dicegah ? ' boleh diterbitkan. Simpan ulang perubahannya.' : ' sudah tampil di website.') : ' tidak bisa ditampilkan di website.'),
                'type' => 'konten', 'url' => $dasar . admin_path() . '/' . $post->type . '/' . $post->id . '/edit', 'is_read' => false, 'user_id' => $post->user_id,
            ]);
        });
    }

    /**
     * Memeriksa konten yang sudah terbit, sedikit demi sedikit. Tidak ada yang disembunyikan; hasilnya hanya didaftar.
     *
     * @return array{terakhir: int, diperiksa: int, ditemukan: int, selesai: bool}
     */
    public static function pindai(int $sesudah, float $detik = 4): array
    {
        $mulai = microtime(true);
        $opsi = self::opsi();
        $n = $temu = 0;
        do {
            $daftar = self::terbit()->where('id', '>', $sesudah)->orderBy('id')->limit(50)
                ->get(['id', 'type', 'status', 'user_id', ...ContentScanner::KOLOM, ...(config('modules.multisite_enabled') ? ['tenant_id'] : [])]);
            $baris = DB::table(self::TABEL)->whereIn('post_id', $daftar->modelKeys())->get()->keyBy('post_id');
            foreach ($daftar as $post) {
                $b = $baris->get($post->id);
                $alasan = self::alasan($post, $opsi, $b, false);
                if ($alasan) {
                    self::catat($post, $alasan, self::TEMUAN, $b);
                    $temu++;
                } elseif ($b?->keadaan === self::TEMUAN) {
                    self::bersihkan($b);
                }
                $sesudah = $post->id;
                $n++;
            }
        } while ($daftar->count() === 50 && microtime(true) - $mulai < $detik);

        return ['terakhir' => $sesudah, 'diperiksa' => $n, 'ditemukan' => $temu, 'selesai' => $daftar->count() < 50];
    }

    public static function terbit(): Builder
    {
        return Post::query()->withoutGlobalScope('tenant')->where('status', 'publish');
    }

    public static function json(?string $isi): array
    {
        $hasil = json_decode((string) $isi, true);

        return is_array($hasil) ? $hasil : [];
    }
}
