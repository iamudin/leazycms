<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Facades\Cache;
use Leazycms\Web\Models\Option;
use Leazycms\Web\Models\Tenant;

/** Tampilan halaman login pilihan pemilik website. Tanpa pilihan apa pun hasilnya sama dengan tampilan bawaan. */
class LoginTheme
{
    /** nama => [judul, keterangan] */
    public const TATA = [
        'tengah' => ['Kartu di tengah', 'Sederhana dan rapi'],
        'kaca' => ['Kartu kaca', 'Tembus pandang di atas latar'],
        'kiri' => ['Gambar di kiri', 'Layar terbagi dua'],
        'kanan' => ['Gambar di kanan', 'Layar terbagi dua'],
        'bingkai' => ['Kartu lebar', 'Gambar dan formulir menyatu'],
        'spanduk' => ['Spanduk atas', 'Kartu menumpang di spanduk'],
    ];

    public const LATAR = [
        'polos' => ['Polos', 'Satu warna'],
        'gradasi' => ['Gradasi', 'Perpaduan dua warna'],
        'pola' => ['Pola', 'Gradasi dengan motif'],
        'aurora' => ['Aurora', 'Cahaya bergerak pelan'],
        'gambar' => ['Gambar', 'Foto dengan lapisan warna'],
    ];

    /** Warna utama dan warna kedua. */
    public const PADUAN = [
        'Biru' => ['#2563eb', '#172554'],
        'Hijau' => ['#15803d', '#052e16'],
        'Toska' => ['#0f766e', '#083344'],
        'Ungu' => ['#7c3aed', '#1e1b4b'],
        'Merah' => ['#be123c', '#3b0764'],
        'Jingga' => ['#c2410c', '#431407'],
        'Emas' => ['#a16207', '#1c1917'],
        'Malam' => ['#334155', '#020617'],
    ];

    /** Nilai login_for_all di website utama. 1 sudah dipakai sejak awal, jadi artinya tidak boleh berubah. */
    public const BERLAKU = [
        0 => ['Tiap website bebas', 'Setiap tenant mengatur halaman loginnya sendiri.'],
        1 => ['Wajib sama semua', 'Semua tenant mengikuti tampilan di sini, tanpa pengecualian.'],
        2 => ['Sama, kecuali yang diizinkan', 'Tenant mengikuti tampilan di sini. Yang diberi izin "Tampilan login sendiri" di menu Tenants bisa mengaturnya sendiri.'],
    ];

    private const BAWAAN = [
        'login_layout' => 'tengah', 'login_background' => 'polos',
        'login_accent' => '#2563eb', 'login_accent2' => '#172554', 'login_bg_color' => '#f0f2f5',
        'login_overlay_color' => '#172554', 'login_overlay' => 55, 'login_blur' => 0,
        'login_image' => '', 'login_greeting' => '', 'login_message' => '',
    ];

    private function __construct(private array $isi, private bool $milikUtama = false)
    {
    }

    /** @return array<string,array<int,string>> */
    public static function aturan(): array
    {
        $warna = ['sometimes', 'required', 'regex:/^#[0-9a-f]{6}$/i'];

        return [
            'login_layout' => ['sometimes', 'required', 'in:' . implode(',', array_keys(self::TATA))],
            'login_background' => ['sometimes', 'required', 'in:' . implode(',', array_keys(self::LATAR))],
            'login_accent' => $warna, 'login_accent2' => $warna, 'login_bg_color' => $warna, 'login_overlay_color' => $warna,
            'login_overlay' => ['sometimes', 'required', 'integer', 'between:0,95'],
            'login_blur' => ['sometimes', 'required', 'integer', 'between:0,20'],
            'login_greeting' => ['sometimes', 'nullable', 'string', 'max:80'],
            'login_message' => ['sometimes', 'nullable', 'string', 'max:200'],
        ];
    }

    public static function tersimpan(): self
    {
        if (!self::ikutUtama()) {
            return self::dari(fn ($nama) => get_option($nama));
        }
        $opsi = self::opsiUtama();
        $tema = self::dari(fn ($nama) => $opsi[$nama] ?? null);
        $tema->milikUtama = true;

        return $tema;
    }

    /** Domain utama mengatur tampilan login semua website. Dibaca dari opsi pusat, jadi opsi milik tenant tidak bisa membukanya. */
    public static function berlaku(): int
    {
        $nilai = config('modules.multisite_enabled') && app()->bound('default.options') ? (int) (app('default.options')['login_for_all'] ?? 0) : 0;

        return isset(self::BERLAKU[$nilai]) ? $nilai : 0;
    }

    /** Website ini tenant yang tampilan loginnya ditentukan domain utama. */
    public static function ikutUtama(): bool
    {
        return !is_main_domain() && match (self::berlaku()) {
            0 => false,
            1 => true,
            2 => SiteOption::baca('izin_login') !== '1',
        };
    }

    /** Opsi website utama, memakai simpanan yang sama dengan IdentifyTenant supaya ikut segar saat pengaturannya disimpan. */
    private static function opsiUtama(): array
    {
        $host = parse_url(config('app.url'), PHP_URL_HOST);

        return array_merge(app('default.options'), Cache::rememberForever("tenant:{$host}:options", fn () => Option::withoutGlobalScope('tenant')
            ->where('tenant_id', Tenant::where('domain', $host)->value('id'))->pluck('value', 'name')->toArray()));
    }

    /** Berkas gambar latar milik website utama yang boleh ditampilkan di halaman login tenant. */
    public function berkasUtama(): ?object
    {
        if (!$this->milikUtama || $this->background !== 'gambar' || $this->image === '') {
            return null;
        }
        $berkas = media($this->image, parse_url(config('app.url'), PHP_URL_HOST))->getData();

        return $berkas && !isset($berkas->file_auth) && empty($berkas->encrypt_key) && str_starts_with((string) $berkas->file_type, 'image/') ? $berkas : null;
    }

    /** Nilai yang tidak dikenal kembali ke bawaan, jadi halaman login tidak pernah rusak karena pengaturan. */
    public static function dari(callable $ambil): self
    {
        $isi = self::BAWAAN;
        foreach ($isi as $nama => $bawaan) {
            $nilai = $ambil($nama);
            if (!is_scalar($nilai) || $nilai === '') {
                continue;
            }
            $nilai = (string) $nilai;
            $isi[$nama] = match (true) {
                $nama === 'login_layout' => isset(self::TATA[$nilai]) ? $nilai : $bawaan,
                $nama === 'login_background' => isset(self::LATAR[$nilai]) ? $nilai : $bawaan,
                is_int($bawaan) => max(0, min($nama === 'login_blur' ? 20 : 95, (int) $nilai)),
                str_starts_with((string) $bawaan, '#') => preg_match('/^#[0-9a-f]{6}$/i', $nilai) ? strtolower($nilai) : $bawaan,
                default => $nilai,
            };
        }

        return new self($isi);
    }

    public function __get(string $nama): mixed
    {
        return $this->isi['login_' . $nama];
    }

    public function __isset(string $nama): bool
    {
        return isset($this->isi['login_' . $nama]);
    }

    public function gambar(): ?string
    {
        // Media dibatasi per domain, jadi gambar milik website utama lewat rute khusus
        if ($this->milikUtama) {
            return $this->berkasUtama() ? route('login.latar', basename($this->image)) : null;
        }

        return $this->background === 'gambar' && $this->image !== '' && media_exists($this->image) ? url($this->image) : null;
    }

    /** Tampilan bawaan: nama website di luar kartu, di atas satu warna. */
    public function sederhana(): bool
    {
        return $this->layout === 'tengah' && $this->background === 'polos';
    }

    /** Foto dan warna terang butuh bayangan di belakang tulisan putihnya. */
    public function perluBayangan(): bool
    {
        return $this->background !== 'polos' && ($this->background === 'gambar' || min(self::kontras('#ffffff', $this->accent), self::kontras('#ffffff', $this->accent2)) < 5.5);
    }

    /** Isi blok :root. Semua warnanya sudah pasti berbentuk #rrggbb. */
    public function gaya(): string
    {
        $polos = $this->background === 'polos';
        $tinta = $polos ? self::tinta($this->bg_color) : '#ffffff';
        $gelap = $tinta === '#ffffff';
        $v = [
            '--aksen' => $this->accent,
            '--aksen-gelap' => self::campur($this->accent, '#000000', .16),
            '--aksen-tinta' => self::tinta($this->accent),
            '--aksen-lembut' => self::campur($this->accent, '#f6f8fb', .93),
            '--aksen-cincin' => $this->accent . '33',
            '--kedua' => $this->accent2,
            '--tengah' => self::campur($this->accent, $this->accent2, .5),
            '--terang' => self::campur($this->accent, '#ffffff', .35),
            '--latar' => $this->bg_color,
            '--tinta' => $gelap ? '#ffffff' : '#1e293b',
            '--tinta-redup' => $gelap ? 'rgba(255,255,255,.86)' : ($this->bg_color === self::BAWAAN['login_bg_color'] ? '#64748b' : '#334155'),
            '--selubung' => $this->overlay_color,
            '--pekat' => (string) round($this->overlay / 100, 2),
            '--buram' => $this->blur . 'px',
        ];

        return implode(' ', array_map(fn ($k, $n) => "{$k}: {$n};", array_keys($v), $v));
    }

    /** Tulisan putih atau gelap, mana yang lebih terbaca di atas warna ini. Putih didahulukan selama masih jelas. */
    private static function tinta(string $warna): string
    {
        return self::kontras('#ffffff', $warna) >= 4.5 || self::kontras('#ffffff', $warna) >= self::kontras('#1e293b', $warna) ? '#ffffff' : '#1e293b';
    }

    private static function kontras(string $a, string $b): float
    {
        $terang = function (string $w) {
            [$r, $g, $b] = array_map(fn ($n) => ($n /= 255) <= .04045 ? $n / 12.92 : (($n + .055) / 1.055) ** 2.4, self::rgb($w));

            return .2126 * $r + .7152 * $g + .0722 * $b + .05;
        };
        [$x, $y] = [$terang($a), $terang($b)];

        return max($x, $y) / min($x, $y);
    }

    private static function campur(string $a, string $b, float $bagian): string
    {
        return vsprintf('#%02x%02x%02x', array_map(fn ($x, $y) => (int) round($x * (1 - $bagian) + $y * $bagian), self::rgb($a), self::rgb($b)));
    }

    /** @return array<int,int> */
    private static function rgb(string $warna): array
    {
        return array_map('hexdec', str_split(substr($warna, 1), 2));
    }
}
