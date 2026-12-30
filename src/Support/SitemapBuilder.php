<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tag;

/**
 * Peta situs untuk mesin pencari. Data dibaca bertahap dan langsung ditulis ke berkas, supaya situs dengan puluhan ribu
 * data tidak menghabiskan memori. Berkas lama tetap melayani sampai yang baru selesai.
 */
class SitemapBuilder
{
    /** Batas alamat per berkas menurut aturan peta situs. */
    public static int $perBerkas = 50000;

    /** Pengganti folder penyimpanan, untuk pengujian. */
    public static ?string $folder = null;

    private const SEKALI_BACA = 5000;

    /** Situs sebesar ini disusun ulang paling sering sejam sekali, selebihnya tiap menit. */
    private const BESAR = 10000;

    /** @var resource|null */
    private $tulis = null;

    private int $bagian = 0;
    private int $isi = 0;
    private int $jumlah = 0;
    private string $sementara;

    private function __construct(private string $dir, private string $dasar)
    {
        $this->sementara = '.baru-' . bin2hex(random_bytes(6));
    }

    /** Lokasi berkas yang siap dikirim, atau null bila bagian itu tidak ada. */
    public static function berkas(string $nama): ?string
    {
        $kunci = config('modules.multisite_enabled') ? request()->getHost() : 'default';
        $dir = (self::$folder ?? storage_path('app/sitemaps')) . DIRECTORY_SEPARATOR . $kunci;
        $utama = $dir . DIRECTORY_SEPARATOR . 'sitemap.xml';

        if (!Cache::get("peta-situs:{$kunci}") || !is_file($utama)) {
            $gembok = Cache::lock("peta-situs-susun:{$kunci}", 120);
            if ($gembok->get()) {
                try {
                    self::susun($dir, $kunci, is_file($utama));
                } finally {
                    $gembok->release();
                }
            } elseif (!is_file($utama)) {
                abort(503, '', ['Retry-After' => '60']);
            }
        }
        $berkas = $dir . DIRECTORY_SEPARATOR . $nama;

        return is_file($berkas) ? $berkas : null;
    }

    private static function susun(string $dir, string $kunci, bool $adaLama): void
    {
        File::ensureDirectoryExists($dir);
        $peta = new self($dir, rtrim(request()->getSchemeAndHttpHost(), '/'));
        try {
            $jumlah = $peta->jalankan();
            Cache::put("peta-situs:{$kunci}", true, $jumlah > self::BESAR ? 3600 : 60);
        } catch (\Throwable $e) {
            if (!$adaLama) {
                throw $e;
            }
            // Peta lama lebih berguna daripada halaman galat
            report($e);
            Cache::put("peta-situs:{$kunci}", true, 300);
        } finally {
            $peta->bersihkan();
        }
    }

    private function jalankan(): int
    {
        $modul = $this->modul();
        $jenis = $modul->pluck('name')->filter()->values()->all();
        $pos = fn () => Post::whereIn('type', $jenis)->published()
            ->when($this->situsUtama(), fn ($q, $id) => $q->where('tenant_id', $id))->toBase();

        $terakhir = $pos()->groupBy('type')->select('type', DB::raw('max(updated_at) as akhir'))->pluck('akhir', 'type');
        $umum = $terakhir->max();

        $this->tambah('/', '1.0', $umum);
        foreach ($modul as $m) {
            if ($m->web->index) {
                $this->tambah((string) $m->name, '0.80', $terakhir[$m->name] ?? $umum);
            }
        }
        foreach ($pos()->select('id', 'url', 'type', 'updated_at')->lazyById(self::SEKALI_BACA) as $p) {
            $this->tambah((string) $p->url, $p->type === 'page' ? '0.64' : '0.80', $p->updated_at);
        }

        $tag = Tag::whereStatus('publish')->whereHas('posts', fn ($q) => $q->published()
            ->when($jenis, fn ($q) => $q->whereIn('type', $jenis))
            ->when($this->situsUtama(), fn ($q, $id) => $q->where('tenant_id', $id)));
        foreach ($tag->toBase()->select('id', 'name', 'slug', 'url', 'updated_at')->lazyById(self::SEKALI_BACA) as $t) {
            $alamat = ltrim((string) ($t->url ?: ($t->slug ?: $t->name)), '/');
            $this->tambah(str_starts_with($alamat, 'tags/') ? $alamat : 'tags/' . $alamat, '0.64', $t->updated_at ?: $umum);
        }

        // Alamat tambahan dari add_to_sitemap() di template
        foreach ((array) get_custom_sitemaps() as $c) {
            if (!empty($c['loc'])) {
                $this->tambah(trim((string) $c['loc']), (string) ($c['priority'] ?? '0.80'), !empty($c['lastmod']) ? $c['lastmod'] : $umum);
            }
        }
        $this->selesai();

        return $this->jumlah;
    }

    private function modul()
    {
        $modul = collect(get_module())->where('active', true)->where('public', true)->where('web.detail', true);
        if (!config('modules.multisite_enabled')) {
            return $modul;
        }
        $mati = app()->bound('tenant') ? (app('tenant')->modules ?? []) : [];
        $mati = is_string($mati) ? json_decode($mati, true) : $mati;

        return is_array($mati) && $mati ? $modul->whereNotIn('name', $mati) : $modul;
    }

    /** Kueri di website utama tidak dibatasi otomatis, jadi pemiliknya disebut di sini. */
    private function situsUtama(): ?int
    {
        return config('modules.multisite_enabled') && is_main_domain() && app()->bound('tenant') ? (int) app('tenant')->id : null;
    }

    private function tambah(string $alamat, string $utama, mixed $tanggal): void
    {
        if (!$this->tulis || $this->isi >= self::$perBerkas) {
            $this->tutup();
            $this->bagian++;
            $this->isi = 0;
            $this->tulis = fopen($this->jalur($this->bagian), 'wb') ?: throw new \RuntimeException('Peta situs tidak bisa ditulis.');
            $this->catat('<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n");
        }
        $penuh = preg_match('~^https?://~i', $alamat) ? $alamat : $this->dasar . '/' . ltrim($alamat, '/');
        $this->catat('<url><loc>' . $this->aman($penuh) . '</loc><lastmod>' . $this->tanggal($tanggal) . '</lastmod><priority>' . $this->aman($utama) . "</priority></url>\n");
        $this->isi++;
        $this->jumlah++;
    }

    private function catat(string $teks): void
    {
        if (fwrite($this->tulis, $teks) !== strlen($teks)) {
            throw new \RuntimeException('Peta situs tidak tersimpan utuh, mungkin penyimpanan penuh.');
        }
    }

    private function tutup(): void
    {
        if ($this->tulis) {
            $this->catat("</urlset>\n");
            fclose($this->tulis);
            $this->tulis = null;
        }
    }

    /** Semua bagian baru dipasang setelah lengkap, daftar utamanya paling akhir. */
    private function selesai(): void
    {
        $this->tutup();
        $kini = $this->tanggal(null);
        $daftar = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        for ($i = 1; $i <= $this->bagian; $i++) {
            $daftar .= '<sitemap><loc>' . $this->aman("{$this->dasar}/sitemap_{$i}.xml") . "</loc><lastmod>{$kini}</lastmod></sitemap>\n";
        }
        $utama = $this->jalur(0);
        if (file_put_contents($utama, $daftar . "</sitemapindex>\n") === false) {
            throw new \RuntimeException('Peta situs tidak bisa ditulis.');
        }
        for ($i = 1; $i <= $this->bagian; $i++) {
            rename($this->jalur($i), "{$this->dir}/sitemap_{$i}.xml");
        }
        rename($utama, "{$this->dir}/sitemap.xml");
        foreach (glob("{$this->dir}/sitemap_*.xml") ?: [] as $lama) {
            if (preg_match('~/sitemap_(\d+)\.xml$~', $lama, $n) && (int) $n[1] > $this->bagian) {
                @unlink($lama);
            }
        }
    }

    private function bersihkan(): void
    {
        if ($this->tulis) {
            fclose($this->tulis);
            $this->tulis = null;
        }
        for ($i = 0; $i <= $this->bagian; $i++) {
            @unlink($this->jalur($i));
        }
    }

    private function jalur(int $bagian): string
    {
        return "{$this->dir}/{$this->sementara}-{$bagian}";
    }

    private function aman(string $teks): string
    {
        return htmlspecialchars(preg_replace('/[\x00-\x1F\x7F]/', '', $teks), ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function tanggal(mixed $tanggal): string
    {
        // Jalan pintas untuk tanggal dari database: jauh lebih ringan daripada Carbon bila datanya puluhan ribu
        if (is_string($tanggal) && preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $tanggal) && ($detik = strtotime($tanggal))) {
            return date('c', $detik);
        }
        try {
            return ($tanggal ? Carbon::parse($tanggal) : now())->toIso8601String();
        } catch (\Throwable) {
            return now()->toIso8601String();
        }
    }
}
