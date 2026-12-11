<?php

namespace Leazycms\Web\Support;

use Illuminate\Support\Str;

/**
 * Pemeriksa tulisan kode untuk editor template. Dipakai sebelum menyimpan dan oleh pratinjau.
 *
 * Hasilnya null bila benar, atau ['message' => ..., 'line' => ...] dengan nomor baris seperti di editor.
 * Kodenya hanya dibaca, tidak dijalankan. Pengecualiannya moduleError(), khusus modules.blade.php.
 */
class TemplateSyntax
{
    /** Pembuka dan penutup blok yang membuat halaman galat bila salah satunya hilang. */
    private const BLOCKS = [
        'if' => 'endif',
        'unless' => 'endunless',
        'isset' => 'endisset',
        'empty' => 'endempty',
        'for' => 'endfor',
        'foreach' => 'endforeach',
        'forelse' => 'endforelse',
        'while' => 'endwhile',
        'switch' => 'endswitch',
        'auth' => 'endauth',
        'guest' => 'endguest',
        'can' => 'endcan',
        'cannot' => 'endcannot',
        'canany' => 'endcanany',
        'env' => 'endenv',
        'production' => 'endproduction',
        'once' => 'endonce',
        'error' => 'enderror',
        'session' => 'endsession',
        'hasSection' => 'endif',
        'sectionMissing' => 'endif',
    ];

    /** Sebagian nama di atas hanya pembuka blok bila diikuti kurung, mis. @empty di dalam @forelse bukan pembuka. */
    private const WITHOUT_PARENTHESES = ['auth', 'guest', 'production', 'once'];

    private const WITH_ARGUMENTS = ['elseif', 'extends', 'section', 'yield', 'push', 'include', 'includeIf', 'includeWhen', 'includeFirst', 'each'];

    /** Kurung beserta isinya sampai penutup pasangannya. Kurung di dalam string tidak dihitung. */
    private const PARENTHESES = '/\((?:[^()\'"]++|\'(?:\\\\.|[^\'\\\\])*+\'|"(?:\\\\.|[^"\\\\])*+"|(?0))*+\)/As';

    public static function check(string $file, string $content): ?array
    {
        if (!str_ends_with($file, '.php')) {
            return null;
        }
        if (!str_ends_with($file, '.blade.php') || basename($file) === 'modules.blade.php') {
            return static::parse(fn () => $content);
        }

        $content = static::keepLineNumbers(str_replace("\r\n", "\n", $content));

        if (!$error = static::parse(fn () => app('blade.compiler')->compileString($content))) {
            return static::leftover($content);
        }

        // Pesan PHP menunjuk tempat penulisan mulai tidak masuk akal, sering jauh dari penyebabnya
        return static::swallowed($content) ?? static::leftover($content) ?? static::unclosedBlock($content) ?? $error;
    }

    /**
     * Blade menghapus baris komentar dan menambah baris setelah {{ }}, sehingga nomor baris galat meleset.
     * Di sini keduanya dibuat tetap, jadi nomor baris hasil kompilasi sama dengan yang tampil di editor.
     */
    public static function keepLineNumbers(string $content): string
    {
        $content = preg_replace_callback('/\{\{--.*?--\}\}/s', static::blank(...), $content);

        return preg_replace('/(\}\}|!!\})\n/', "$1 \n", $content);
    }

    /**
     * Jalankan isi modules.blade.php yang baru tanpa menyimpannya. Berkas ini dimuat di setiap halaman,
     * dan galat di tengahnya membuat modul di bawahnya hilang dari situs.
     */
    public static function moduleError(string $content): ?array
    {
        // Fungsi dan class yang sudah dimuat tidak bisa dideklarasikan ulang; mencobanya mematikan proses
        if (static::declaresGlobally($content)) {
            return null;
        }

        $level = ob_get_level();

        try {
            ob_start();
            // Peringatan diabaikan seperti saat berkas ini dimuat oleh CmsServiceProvider
            (static function () {
                @eval('?>' . func_get_arg(0));
            })($content);

            return null;
        } catch (\Throwable $e) {
            foreach (array_merge([['file' => $e->getFile(), 'line' => $e->getLine()]], $e->getTrace()) as $frame) {
                if (str_contains($frame['file'] ?? '', "eval()'d code")) {
                    $line = $frame['line'];
                    break;
                }
            }

            return ['message' => $e->getMessage(), 'line' => $line ?? null];
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    private static function declaresGlobally(string $content): bool
    {
        $depth = 0;
        $tokens = array_values(array_filter(token_get_all($content), fn ($token) => !is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)));

        foreach ($tokens as $i => $token) {
            if ($token === '{' || (is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                $depth++;
            } elseif ($token === '}') {
                $depth--;
            } elseif ($depth === 0 && is_array($token) && in_array($token[0], [T_FUNCTION, T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)
                && is_array($tokens[$i + 1] ?? null) && $tokens[$i + 1][0] === T_STRING && ($tokens[$i - 1][0] ?? null) !== T_DOUBLE_COLON) {
                return true;
            }
        }

        return false;
    }

    private static function parse(callable $code): ?array
    {
        try {
            token_get_all($code(), TOKEN_PARSE);

            return null;
        } catch (\Throwable $e) {
            return ['message' => $e->getMessage(), 'line' => $e instanceof \ParseError ? $e->getLine() : null];
        }
    }

    /* ---- Penyebab yang mudah dimengerti ---- */

    /** Kosongkan bagian ini tanpa mengubah jumlah barisnya. */
    private static function blank(array $match): string
    {
        return str_repeat("\n", substr_count($match[0], "\n"));
    }

    private static function error(string $message, string $content, int $offset): array
    {
        return ['message' => $message, 'line' => 1 + substr_count($content, "\n", 0, $offset)];
    }

    private static function withoutStrings(string $code): string
    {
        return preg_replace('/\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*"/s', '', $code);
    }

    /** Bagian yang tidak diolah Blade: @verbatim, kode PHP, dan tanda yang sengaja ditulis apa adanya dengan @. */
    private static function withoutPhp(string $content): string
    {
        return preg_replace_callback([
            '/(?<!@)@verbatim.*?@endverbatim/s',
            '/(?<!@)@php.*?@endphp/s',
            '/<\?(?:php|=).*?(?:\?>|\z)/s',
            '/@\{\{.*?\}\}|@\{!!.*?!!\}/s',
        ], static::blank(...), $content);
    }

    /** Tanda yang tidak ditutup lalu menelan kode sesudahnya sampai penutup milik tanda lain. */
    private static function swallowed(string $content): ?array
    {
        if (preg_match_all('/(?<!@)@php(.*?)@endphp/s', $content, $blocks, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($blocks as $block) {
                if (preg_match('/(?<![@\w])@php\b/', static::withoutStrings($block[1][0]))) {
                    return static::error(str_starts_with(ltrim($block[1][0]), '(')
                        ? '@php(...) satu baris tidak bisa dipakai di atas blok @php lain. Tulis sebagai @php ... @endphp'
                        : '@php belum ditutup dengan @endphp', $content, $block[0][1]);
                }
            }
        }

        $content = static::withoutPhp($content);

        foreach (['{!!' => '!!}', '{{' => '}}'] as $open => $close) {
            preg_match_all('/' . preg_quote($open) . '\s*(.+?)\s*' . preg_quote($close) . '/s', $content, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

            foreach ($tags as $tag) {
                if (preg_match('/\{\{|\{!!|!!\}|\}\}|<\/\w/', static::withoutStrings($tag[1][0]))) {
                    return static::error(str_starts_with($tag[1][0], '--')
                        ? 'Catatan {{-- belum ditutup dengan --}}'
                        : "$open belum ditutup dengan $close", $content, $tag[0][1]);
                }
            }
            $content = preg_replace_callback('/' . preg_quote($open) . '\s*(.+?)\s*' . preg_quote($close) . '/s', static::blank(...), $content);
        }

        return null;
    }

    /**
     * Tanda yang tidak punya pasangan sampai akhir berkas. Halamannya tidak galat, tetapi kodenya tampil
     * sebagai tulisan kepada pengunjung.
     */
    private static function leftover(string $content): ?array
    {
        $content = static::withoutEchoes($content);

        $patterns = [
            '/\{\{--/' => 'Catatan {{-- belum ditutup dengan --}}',
            '/\{!!/' => '{!! belum ditutup dengan !!}',
            '/\{\{/' => '{{ belum ditutup dengan }}',
            '/!!\}/' => '!!} tidak punya pembuka {!!',
            '/(?<![@\w])@php\b(?!\s*\()/' => '@php belum ditutup dengan @endphp',
            '/(?<![@\w])@endphp\b/' => '@endphp tidak punya pembuka @php',
        ];

        foreach ($patterns as $pattern => $message) {
            if (preg_match($pattern, $content, $match, PREG_OFFSET_CAPTURE)) {
                return static::error($message, $content, $match[0][1]);
            }
        }

        // Blade membiarkan directive yang kurungnya tidak pernah ditutup menjadi tulisan biasa
        $names = implode('|', [...array_keys(self::BLOCKS), ...self::WITH_ARGUMENTS]);
        preg_match_all("/(?<![@\\w])@($names)[ \\t]*(?=\\()/", $content, $directives, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($directives as [$directive, $name]) {
            if (preg_match(self::PARENTHESES, $content, $match, 0, $directive[1] + strlen($directive[0])) === 0) {
                return static::error("Kurung pada @{$name[0]}( belum ditutup", $content, $directive[1]);
            }
        }

        // Hanya bentuk { $nama }} dan { $nama->... }}: }} sendirian wajar dipakai penutup kode JavaScript dan CSS
        $content = preg_replace_callback('#<(script|style)\b.*?</\1\s*>#is', static::blank(...), $content);

        return preg_match('/(?<!\{)\{\s*\$\w+(?:(?:\??->|\[|::)[^{}]*)?\s*\}\}/', $content, $match, PREG_OFFSET_CAPTURE)
            ? static::error('Pembuka {{ kurang satu kurung kurawal', $content, $match[0][1])
            : null;
    }

    private static function withoutEchoes(string $content): string
    {
        return preg_replace_callback(['/\{!!\s*.+?\s*!!\}/s', '/\{\{\s*.+?\s*\}\}/s'], static::blank(...), static::withoutPhp($content));
    }

    /** Mis. @if tanpa @endif. Hanya dipakai bila PHP sudah menyatakan kodenya salah. */
    private static function unclosedBlock(string $content): ?array
    {
        $content = static::withoutEchoes($content);
        $open = [];

        preg_match_all('/(?<![@\w])@(\w+)([ \t]*\()?/', $content, $directives, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($directives as $directive) {
            $name = $directive[1][0];

            if (isset(self::BLOCKS[$name]) && (isset($directive[2]) || in_array($name, self::WITHOUT_PARENTHESES, true))) {
                $open[] = [$name, $directive[0][1]];
            } elseif (in_array($name, self::BLOCKS, true)) {
                [$opener, $offset] = array_pop($open) ?? [null, null];

                if ($opener === null) {
                    return static::error("@$name tidak punya pembuka @" . Str::after($name, 'end'), $content, $directive[0][1]);
                }
                if (self::BLOCKS[$opener] !== $name) {
                    return static::error("@$opener belum ditutup dengan @" . self::BLOCKS[$opener], $content, $offset);
                }
            }
        }

        if ($open) {
            [$opener, $offset] = end($open);

            return static::error("@$opener belum ditutup dengan @" . self::BLOCKS[$opener], $content, $offset);
        }

        return null;
    }
}
