<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Collection;

/**
 * Kelompok modul di sidebar panel. Modul memilihnya lewat kunci 'group' di add_module() atau use_module();
 * tanpa kunci itu, modul yang punya isian khusus admin (admin_only) dianggap data kiriman pengunjung.
 */
class MenuGroups
{
    public const MASUK = 'masuk';

    public const ISI = 'isi';

    private const BAWAAN = [
        self::MASUK => ['title' => 'Dari Pengunjung', 'icon' => 'fa-inbox', 'position' => 1],
        self::ISI => ['title' => 'Isi Website', 'icon' => 'fa-globe', 'position' => 2],
    ];

    public static function daftarkan(string $kunci, string $judul, string $ikon, int $posisi): void
    {
        $semua = (array) config('modules.menu_groups', []);
        $semua[$kunci] = ['title' => $judul, 'icon' => $ikon, 'position' => $posisi];
        config(['modules.menu_groups' => $semua]);
    }

    /** @return array<string, array{title: string, icon: string, position: int}> menurut urutannya */
    public static function semua(): array
    {
        $semua = array_replace(self::BAWAAN, (array) config('modules.menu_groups', []));
        uasort($semua, fn ($a, $b) => $a['position'] <=> $b['position']);

        return $semua;
    }

    /** Kunci kelompok sebuah modul. Kelompok yang tidak dikenal (salah ketik) jatuh ke Isi Website supaya menunya tidak hilang. */
    public static function untuk(object $modul): string
    {
        $pilihan = $modul->group ?? null;
        if (is_string($pilihan) && $pilihan !== '') {
            return isset(self::semua()[$pilihan]) ? $pilihan : self::ISI;
        }

        return self::kirimanPengunjung($modul) ? self::MASUK : self::ISI;
    }

    /**
     * @param  Collection<int, object>  $modul  sudah disaring menurut hak akses dan diurutkan
     * @return array<string, array{title: string, icon: string, position: int, isi: Collection}> hanya kelompok yang berisi
     */
    public static function susun(Collection $modul): array
    {
        $isi = $modul->groupBy(fn ($m) => self::untuk($m));

        return collect(self::semua())->filter(fn ($g, $k) => $isi->has($k))->map(fn ($g, $k) => $g + ['isi' => $isi[$k]])->all();
    }

    private static function kirimanPengunjung(object $modul): bool
    {
        $isian = $modul->form->custom_field ?? null;
        if (!is_iterable($isian) && !is_object($isian)) {
            return false;
        }
        foreach ($isian as $f) {
            $rinci = is_array($f) ? ($f[1] ?? null) : null;
            if (is_object($rinci) && !empty($rinci->admin_only)) {
                return true;
            }
        }

        return false;
    }
}
