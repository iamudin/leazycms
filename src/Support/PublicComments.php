<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\File;
use Leazycms\FLC\Models\Comment;
use Leazycms\Web\Models\Post;

/**
 * Komentar pengunjung di halaman publik. Pilihannya satu, di halaman Komentar: tidak ada, tulisan yang dipilih, atau semua
 * tulisan. Selama belum pernah dipilih, website berjalan seperti sebelumnya: komentar hanya muncul lewat formulir template.
 */
class PublicComments
{
    public const OPSI = 'komentar_di';

    public const PILIHAN = ['tidak', 'pilihan', 'semua'];

    /** Komentar baru: 'periksa' menunggu pengelola (bawaan), 'tampil' langsung terlihat. */
    public const OPSI_BARU = 'komentar_baru';

    public const BARU = ['periksa', 'tampil'];

    /** Modul tulisan. Modul lain ikut atau tidak dengan 'web' => ['comment' => true / false]. */
    private const TULISAN = ['berita', 'artikel', 'article', 'blog', 'cerita', 'kisah', 'kabar', 'opini', 'kolom', 'catatan', 'edukasi', 'resep', 'cek-fakta'];

    /** Pilihan yang sudah disimpan, atau null bila belum pernah diatur. */
    public static function tersimpan(): ?string
    {
        $nilai = SiteOption::baca(self::OPSI);

        return in_array($nilai, self::PILIHAN, true) ? $nilai : null;
    }

    /** Keadaan untuk panel admin. Template yang punya formulir sendiri sudah memakai cara "tulisan yang dipilih". */
    public static function pilihan(): string
    {
        return self::tersimpan() ?? (self::adaDiTemplate() ? 'pilihan' : 'tidak');
    }

    public static function simpan(string $pilihan): void
    {
        SiteOption::tulis(self::OPSI, $pilihan);
    }

    public static function baru(): string
    {
        return SiteOption::baca(self::OPSI_BARU) === 'tampil' ? 'tampil' : 'periksa';
    }

    public static function simpanBaru(string $pilihan): void
    {
        SiteOption::tulis(self::OPSI_BARU, $pilihan);
    }

    /**
     * Status komentar yang baru dikirim. Yang memuat tautan (umumnya spam) atau data tambahan dan lampiran
     * (bisa berisi data pribadi) selalu menunggu diperiksa.
     */
    public static function statusBaru(string $isi, ?string $tautan, bool $adaTambahan): string
    {
        $bertautan = filled($tautan) || preg_match('#https?:|www\.|[\pL\pN-]\.(com|net|org|id|info|biz|xyz|site|online|shop|store|top|club|vip|link|io|co|me|ly|cc|ru|cn)\b#iu', $isi) === 1;

        return self::baru() === 'tampil' && !$bertautan && !$adaTambahan ? 'publish' : 'draft';
    }

    public static function modulTulisan(?object $modul): bool
    {
        if (!$modul || empty($modul->public) || empty($modul->web->detail) || ($modul->name ?? '') === 'page') {
            return false;
        }

        return (bool) ($modul->web->comment ?? in_array($modul->name, self::TULISAN, true));
    }

    /** @return array<int, string> nama modul tulisan di website ini, untuk keterangan di panel */
    public static function namaModul(): array
    {
        return collect(get_module())->where('active', true)->filter(fn ($m) => self::modulTulisan($m))->pluck('title')->unique()->values()->all();
    }

    public static function terbuka(Post $post, ?object $modul): bool
    {
        return match (self::tersimpan()) {
            'tidak' => false,
            'semua' => self::modulTulisan($modul) || $post->allow_comment === 'Y',
            default => $post->allow_comment === 'Y',
        };
    }

    /** Komentar dipasang otomatis oleh CMS hanya setelah pengelola memilihnya. */
    public static function otomatis(Post $post, ?object $modul): bool
    {
        return match (self::tersimpan()) {
            'pilihan' => $post->allow_comment === 'Y',
            'semua' => self::modulTulisan($modul),
            default => false,
        };
    }

    public static function adaDiTemplate(): bool
    {
        $folder = resource_path('views/template/' . template());

        return is_dir($folder) && collect(File::allFiles($folder))
            ->contains(fn ($f) => str_ends_with($f->getFilename(), '.php') && preg_match('/flc_comment_form\(|name\s*=\s*["\']comment_(content|meta\[)/i', (string) file_get_contents($f->getPathname())) === 1);
    }

    /** Halaman jadi sudah memuat formulir komentar dari templatenya, misalnya lewat flc_comment_form(). */
    public static function formulirTemplate(string $html): bool
    {
        return preg_match('/flc-comment-wrapper|name\s*=\s*["\']comment_(content|meta\[)/i', $html) === 1;
    }

    public static function tampilkan(Post $post): string
    {
        $dasar = Comment::query()->where('commentable_type', $post->getMorphClass())->where('commentable_id', $post->id)->where('status', 'publish');

        return view('cms::layouts.interaksi.komentar', [
            'post' => $post,
            'langsung' => self::baru() === 'tampil',
            'jumlah' => (clone $dasar)->count(),
            'komentar' => (clone $dasar)->whereNull('parent_id')
                ->with(['childs' => fn ($q) => $q->where('status', 'publish')->oldest('id')])->latest('id')->limit(100)->get(),
        ])->render();
    }
}
