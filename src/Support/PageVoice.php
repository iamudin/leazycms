<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;

/** Suara Indonesia untuk pembaca halaman. Suara diminta ke Google sekali saja, lalu disimpan di server. */
class PageVoice
{
    /** Permintaan baru ke Google per menit. Suara yang sudah tersimpan tidak dihitung. */
    private const PER_PENGUNJUNG = 60;
    private const SELURUH_SERVER = 300;

    /** Berkas suara yang disimpan; yang paling lama dibuat dihapus lebih dulu. */
    private const PALING_BANYAK = 3000;

    private const JEDA = 'suara_halaman_jeda';

    /** Lokasi berkas suara, atau kode jawaban HTTP bila suara tidak bisa diberikan. */
    public static function berkas(mixed $teks, ?string $ip): string|int
    {
        $teks = is_string($teks) ? mb_substr(trim((string) preg_replace('/\s+/u', ' ', $teks)), 0, 250) : '';
        if ($teks === '') {
            return 404;
        }
        $lokasi = static::folder() . '/' . hash('sha256', $teks) . '.mp3';
        if (is_file($lokasi)) {
            return $lokasi;
        }

        // Google sedang menolak atau tidak menjawab: jangan menahan server untuk setiap kalimat
        if (Cache::has(self::JEDA)) {
            return 503;
        }
        $batas = ['suara_halaman:' . sha1((string) $ip) => self::PER_PENGUNJUNG, 'suara_halaman:semua' => self::SELURUH_SERVER];
        foreach ($batas as $kunci => $jumlah) {
            if (RateLimiter::tooManyAttempts($kunci, $jumlah)) {
                return 429;
            }
        }
        foreach (array_keys($batas) as $kunci) {
            RateLimiter::hit($kunci);
        }

        $suara = static::ambil($teks);

        return $suara === null ? 404 : (static::simpan($lokasi, $suara) ? $lokasi : 503);
    }

    public static function folder(): string
    {
        return storage_path('framework/cache/suara-halaman');
    }

    private static function ambil(string $teks): ?string
    {
        try {
            $jawaban = Http::connectTimeout(3)->timeout(6)->withoutRedirecting()->withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Referer' => 'https://translate.google.com/',
            ])->get('https://translate.google.com/translate_tts', ['ie' => 'UTF-8', 'tl' => 'id', 'client' => 'tw-ob', 'q' => $teks]);
        } catch (ConnectionException) {
            Cache::put(self::JEDA, 1, 60);

            return null;
        }
        if ($jawaban->redirect() || in_array($jawaban->status(), [403, 429], true)) {
            Cache::put(self::JEDA, 1, 60);
        }

        return $jawaban->status() === 200 && str_starts_with(strtolower($jawaban->header('Content-Type')), 'audio/') && strlen($jawaban->body()) > 50
            ? $jawaban->body() : null;
    }

    private static function simpan(string $lokasi, string $suara): bool
    {
        $folder = dirname($lokasi);
        if (!is_dir($folder) && !@mkdir($folder, 0755, true) && !is_dir($folder)) {
            return false;
        }
        if (random_int(1, 50) === 1) {
            static::rapikan($folder);
        }
        // Ditulis ke berkas sementara dulu, supaya pengunjung lain tidak menerima suara yang baru setengah tertulis
        $sementara = $lokasi . '.' . bin2hex(random_bytes(6));

        return @file_put_contents($sementara, $suara) !== false && @rename($sementara, $lokasi);
    }

    private static function rapikan(string $folder, int $sisa = self::PALING_BANYAK): void
    {
        $umur = [];
        foreach (glob($folder . '/*.mp3*') ?: [] as $f) {
            $umur[$f] = (int) @filemtime($f);
        }
        asort($umur);
        foreach (array_slice(array_keys($umur), 0, max(0, count($umur) - $sisa)) as $f) {
            @unlink($f);
        }
    }
}
