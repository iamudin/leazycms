<?php

namespace Leazycms\Web\Support;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\QueryException;
use Illuminate\Support\Str;
use Leazycms\Web\Models\User;
use Monolog\LogRecord;
use Throwable;

/**
 * Menyaring semua catatan log sebelum ditulis: password, kunci, token, dan data pribadi disembunyikan, isi formulir
 * tidak ikut, dan jejak error diringkas. Dipasang di setiap channel, jadi catatan dari Laravel dan paket lain ikut tersaring.
 */
class LogSensor
{
    public const TUTUP = '[disembunyikan]';

    /** Nama kolom yang nilainya tidak boleh tertulis. */
    private const RAHASIA = '/pass(?!ed|ing|ive)|sandi|pwd|token|secret|rahasia|kunci|api[_-]?key|private|credential|otp|captcha|signature|p256dh|authorization|cookie|(^|[_.-])(pin|key|auth|cvv|nik|kk|endpoint)($|[_.-])/i';

    private const PANJANG_PESAN = 1500;

    private const PANJANG_NILAI = 500;

    private const JEJAK = 8;

    /** Dipanggil sebelum channel pertama dibuat. */
    public static function pasang(Application $app): void
    {
        $semua = (array) $app['config']->get('logging.channels', []);
        $hari = (int) ($semua['daily']['days'] ?? 14) ?: 14;
        foreach ($semua as $nama => $c) {
            if (!is_array($c) || !isset($c['driver']) || $nama === 'null') {
                continue;
            }
            // Satu berkas yang tumbuh terus diganti berkas harian yang terhapus sendiri
            if ($c['driver'] === 'single' && basename((string) ($c['path'] ?? '')) === 'laravel.log') {
                $c = ['driver' => 'daily', 'days' => $c['days'] ?? $hari] + $c;
            }
            if ($c['driver'] === 'stack' && is_array($c['channels'] ?? null) && in_array('daily', $c['channels'], true)) {
                $c['channels'] = array_values(array_diff($c['channels'], ['single']));
            }
            $c['tap'] = array_values(array_unique([...(array) ($c['tap'] ?? []), self::class]));
            $semua[$nama] = $c;
        }
        $app['config']->set('logging.channels', $semua);
    }

    public function __invoke($logger): void
    {
        $monolog = $logger->getLogger();
        if (method_exists($monolog, 'pushProcessor')) {
            $monolog->pushProcessor(fn (LogRecord $r) => self::saring($r));
        }
    }

    public static function saring(LogRecord $r): LogRecord
    {
        try {
            $konteks = $r->context;
            $galat = null;
            if (($konteks['exception'] ?? null) instanceof Throwable) {
                $galat = self::galat($konteks['exception'], $r->message);
                unset($konteks['exception']);
            }
            $konteks = self::isi($konteks) + ($galat ? ['galat' => $galat] : []);
            $web = app()->bound('request') && (!app()->runningInConsole() || app()->runningUnitTests());
            // Paket media menulis email sebagai penanda pengguna
            if (!isset($konteks['user']) && !isset($konteks['username']) && $web && auth()->hasUser()) {
                unset($konteks['user_id'], $konteks['userId']);
                $konteks['user'] = ['id' => auth()->id(), 'name' => auth()->user()->name];
            }
            if (!isset($konteks['browser']) && $web) {
                $konteks += self::perangkat(request()->userAgent());
            }
            if (!isset($konteks['situs']) && config('modules.multisite_enabled') && $web) {
                $konteks['situs'] = request()->getHost();
            }

            return $r->with(message: self::teks($r->message, self::PANJANG_PESAN), context: $konteks);
        } catch (Throwable) {
            // Lebih baik kehilangan rincian daripada menulis isi yang belum tersaring
            return $r->with(message: 'Catatan tidak bisa disaring, isinya tidak ditulis.', context: []);
        }
    }

    public static function rahasia(string $nama): bool
    {
        return (bool) preg_match(self::RAHASIA, $nama);
    }

    /** Isi formulir diganti daftar nama kolomnya, dan nilai rahasia disembunyikan. */
    public static function isi(array $isi, int $dalam = 0): array
    {
        $hasil = [];
        foreach (array_slice($isi, 0, 40, true) as $nama => $nilai) {
            $n = (string) $nama;
            if ($n === 'payload') {
                $hasil['kolom'] = self::kolom((array) $nilai);
            } elseif (is_string($nama) && self::rahasia($n)) {
                $hasil[$nama] = self::TUTUP;
            } elseif (is_array($nilai)) {
                $hasil[$nama] = $dalam >= 3 ? '[' . count($nilai) . ' isian]' : self::isi($nilai, $dalam + 1);
            } elseif ($nilai instanceof Throwable) {
                $hasil[$nama] = self::galat($nilai);
            } elseif ($nilai instanceof \DateTimeInterface) {
                $hasil[$nama] = $nilai->format('Y-m-d H:i:s');
            } elseif (is_string($nilai) || $nilai instanceof \Stringable) {
                $teks = (string) $nilai;
                // Bagian setelah "?" bisa memuat token dan isian pencarian
                $hasil[$nama] = self::teks(in_array($n, ['url', 'referer', 'alamat'], true) ? strtok($teks, '?') ?: '' : $teks, self::PANJANG_NILAI);
            } elseif (is_object($nilai)) {
                $hasil[$nama] = '[' . class_basename($nilai) . ']';
            } else {
                $hasil[$nama] = $nilai;
            }
        }
        if (count($isi) > 40) {
            $hasil['lainnya'] = count($isi) - 40 . ' isian lagi';
        }

        return $hasil;
    }

    /** @return array<int,string> Nama kolom yang dikirim, tanpa isinya. */
    public static function kolom(array $isi): array
    {
        $nama = array_values(array_filter(array_map('strval', array_keys($isi)), fn ($n) => !in_array($n, ['_token', '_method'], true)));
        $hasil = array_map(fn ($n) => Str::limit(preg_replace('/[^\w.\- \[\]]+/u', '', $n) ?? '', 60, '…'), array_slice($nama, 0, 40));

        return count($nama) > 40 ? [...$hasil, '+' . (count($nama) - 40) . ' kolom'] : $hasil;
    }

    public static function teks(string $teks, int $batas = self::PANJANG_NILAI): string
    {
        if ($teks === '') {
            return '';
        }
        $asli = strlen($teks);
        $teks = mb_strcut($teks, 0, max($batas * 4, 4000));
        // Laravel menempelkan nilai yang sedang disimpan ke pesan error database
        if (str_contains($teks, 'SQLSTATE') || str_contains($teks, 'SQL: ')) {
            $lihat = preg_match('/\(View: ([^)]+)\)\s*$/', $teks, $v) ? " (View: {$v[1]})" : '';
            $teks = preg_replace_callback('/\(Connection: .*?SQL: (.*)$/s', fn ($c) => '(' . self::perintah($c[1]) . ')' . $lihat, $teks) ?? self::TUTUP;
            $teks = preg_replace(["/\\b(entry|value:?) '.*?'(?= for |\\s|$)/is", "/near '.*?' at line/s", '/near ".*?": syntax/s', '/DETAIL:.*$/s'], ["$1 '…'", "near '…' at line", 'near "…": syntax', ''], $teks) ?? self::TUTUP;
        }
        $teks = preg_replace([
            '/data:[\w.+-]+\\\\?\/[\w.+-]+;base64,[\w+\/=\\\\]+/i',
            '/\beyJ[\w-]{8,}\.[\w-]{8,}(\.[\w-]*)?/',
            '/\b(bearer|basic)\s+[\w.~+\/=-]{8,}/i',
            '/\$2[aby]\$\d\d\$[.\/\w]{20,}/',
            '~(://)[^/\s:@]+:[^/\s@]+@~',
            '/(\b[\w.\[-]*(?:password|passwd|sandi|token|secret|rahasia|kunci|api[_-]?key|authorization|otp|signature|captcha)[\w.\]-]*)(\\\\?["\']?\s*(?:=>|[:=])\s*\\\\?["\']?)((?!\[disembunyikan)[^\s"\'&,;)}\]\\\\]{3,})/i',
            '~(?<=/)[A-Za-z0-9]{32,}(?=[/\s"\'?&]|$)~',
            '/\b([\w+-])[\w.+-]*@(?!\dx\.)((?:[\w-]+\.)+[a-z]{2,})/i',
            '/(?<![\d.])(\d{4})\d{12}(?!\d)/',
            '/(?<![\d.])((?:\+?62|0)8\d{2})\d{5,9}(?!\d)/',
        ], [self::TUTUP, self::TUTUP, '$1 ' . self::TUTUP, self::TUTUP, '$1' . self::TUTUP . '@', '$1$2' . self::TUTUP, self::TUTUP, '$1***@$2', '$1************', '$1*****'], $teks) ?? self::TUTUP;
        $potong = mb_strcut($teks, 0, $batas);

        return $potong . (strlen($teks) > $batas || $asli > max($batas * 4, 4000) ? '… (dipotong)' : '');
    }

    /**
     * Browser dan sistem operasi, bukan teks aslinya yang panjang dan bisa diisi apa saja oleh pengirim.
     *
     * @return array{browser:string,os?:string}
     */
    public static function perangkat(?string $agen): array
    {
        $agen = trim((string) $agen);
        if ($agen === '') {
            return ['browser' => 'Tidak disebutkan'];
        }
        $browser = DeviceDetector::browser($agen);
        $os = DeviceDetector::os($agen);
        if (BotDetector::known($agen) || ($browser === 'Lainnya' && $os === 'Lainnya')) {
            // Robot dan program biasanya memperkenalkan diri di awal atau setelah kata "compatible;"
            preg_match('~(?:compatible;\s*)([\w.-]{2,30})|^(?!Mozilla)([\w.-]{2,30})~i', $agen, $c);
            $nama = ($c[1] ?? '') ?: ($c[2] ?? '');

            return ['browser' => 'Robot atau program' . ($nama !== '' ? " ($nama)" : '')];
        }
        $versi = preg_match(match ($browser) {
            'Chrome' => '~(?:Chrome|CriOS|Chromium)/(\d+)~', 'Edge' => '~Edg(?:e|A|iOS)?/(\d+)~', 'Firefox' => '~(?:Firefox|FxiOS)/(\d+)~',
            'Opera' => '~(?:OPR|OPT|Opera)/(\d+)~', 'Safari' => '~Version/(\d+)~', 'Samsung Internet' => '~SamsungBrowser/(\d+)~', default => '~(?!)~',
        }, $agen, $c) ? ' ' . $c[1] : '';

        return ['browser' => $browser . $versi, 'os' => $os];
    }

    /** Perintah database tanpa nilainya, misalnya "insert into `posts`". */
    private static function perintah(string $sql): string
    {
        return preg_match('/^\s*(insert (?:ignore )?into|replace into|update|delete from)\s+([\w.`"\[\]]+)/i', $sql, $c)
            ? "{$c[1]} {$c[2]}"
            : (preg_match('/^\s*(\w+)\b.*?\bfrom\s+([\w.`"\[\]]+)/is', $sql, $c) ? "{$c[1]} … from {$c[2]}" : strtok(trim($sql), " \n(") . ' …');
    }

    /** @return array<string,mixed> Error diringkas: jenis, letak, dan beberapa langkah terakhir tanpa isi argumennya. */
    public static function galat(Throwable $e, string $sudah = ''): array
    {
        $langkah = [];
        foreach ($e->getTrace() as $t) {
            if (isset($t['file']) && !str_contains($t['file'], '/vendor/laravel/') && !str_contains($t['file'], '/vendor/symfony/')) {
                $langkah[] = self::letak($t['file'], $t['line'] ?? 0) . ' ' . (isset($t['class']) ? class_basename($t['class']) . '::' : '') . $t['function'];
            }
            if (count($langkah) >= self::JEJAK) {
                break;
            }
        }
        $sumber = $e;
        while ($sumber->getPrevious() && !$sumber instanceof QueryException) {
            $sumber = $sumber->getPrevious();
        }

        return array_filter([
            'kelas' => $e::class,
            'pesan' => $e->getMessage() === $sudah ? null : self::teks($e->getMessage()),
            'di' => self::letak($e->getFile(), $e->getLine()),
            'sebab' => $sumber !== $e && $sumber->getMessage() !== $e->getMessage() ? class_basename($sumber) . ': ' . self::teks($sumber->getMessage(), 300) : null,
            'sql' => $sumber instanceof QueryException ? Str::limit(preg_replace(["/'(?:[^'\\\\]|\\\\.)*'/s", '/\b\d{5,}\b/'], ["'…'", '…'], $sumber->getSql()) ?? '', 300) : null,
            'jejak' => $langkah,
        ]);
    }

    private static function letak(string $berkas, int $baris): string
    {
        return str_replace([base_path() . '/', 'packages/leazycms/', 'vendor/leazycms/web/'], ['', 'cms/', 'cms/'], $berkas) . ':' . $baris;
    }

    /** Orang kadang mengetik password di kolom username, jadi username yang tidak terdaftar disamarkan. */
    public static function username(?string $nama): string
    {
        $nama = Str::limit((string) $nama, 100, '');
        $ada = rescue(fn () => User::withoutGlobalScopes()->where('username', $nama)->exists(), false, false);

        return $ada ? $nama : mb_substr($nama, 0, 2) . '*** (tidak terdaftar)';
    }
}
