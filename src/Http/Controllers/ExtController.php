<?php
namespace Leazycms\Web\Http\Controllers;
use Leazycms\Web\Models\Post;
use Leazycms\Web\Models\Tag;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Response;

class ExtController extends Controller
{
    public function service_worker()
    {
        $script = view('cms::layouts.sw')->render();
        return Response::make($script)
            ->header('Content-Type', 'application/javascript')
            ->header('Content-Disposition', 'inline; filename="service-worker.js"');
    }
    public function manifest()
    {
        $manifest = [
            'name' => get_option('pwa_name'),
            'short_name' => get_option('pwa_short_name'),
            'description' => get_option('pwa_description'),
            'start_url' => url('/'),
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'theme_color' => '#000000',
            'icons' => [
                [
                    'src' => get_option('pwa_icon_512') ?? noimage(),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any maskable'
                ]
            ]
        ];

        return Response::json($manifest)
            ->header('Content-Type', 'application/json')
            ->header('Content-Disposition', 'inline; filename="site.manifest"');
    }

    public function tts()
    {
        $text = request()->get('text');
        if (empty($text)) {
            abort('404');
        }

        $text = mb_substr(trim($text), 0, 250);
        $url = 'https://translate.google.com/translate_tts?ie=UTF-8&tl=id&client=tw-ob&q=' . urlencode($text);

        try {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
            curl_setopt($ch, CURLOPT_REFERER, 'https://translate.google.com/');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            $audio = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $audio && strlen($audio) > 50) {
                return Response::make($audio, 200, [
                    'Content-Type' => 'audio/mpeg',
                    'Cache-Control' => 'public, max-age=86400'
                ]);
            }
        } catch (\Throwable $e) {}

        abort('404');
    }

    private function sitemapHostKey(): string
    {
        if (config('modules.multisite_enabled')) {
            return request()->getHost();
        }
        return 'default';
    }

    private function sitemapBaseUrl(): string
    {
        return rtrim(request()->getSchemeAndHttpHost(), '/');
    }

    private function sitemapStorageDir(): string
    {
        return storage_path('app/sitemaps/' . $this->sitemapHostKey());
    }

    private function cleanupPublicSitemaps(): void
    {
        $main = public_path('sitemap.xml');
        if (File::exists($main)) {
            File::delete($main);
        }

        $parts = glob(public_path('sitemap_*.xml')) ?: [];
        foreach ($parts as $file) {
            if (is_string($file) && File::exists($file)) {
                File::delete($file);
            }
        }
    }

    private function formatSitemapDate(mixed $date = null): string
    {
        if (empty($date)) {
            return now()->toIso8601String();
        }

        if ($date instanceof \DateTimeInterface) {
            return \Illuminate\Support\Carbon::instance($date)->toIso8601String();
        }

        try {
            return \Illuminate\Support\Carbon::parse($date)->toIso8601String();
        } catch (\Throwable $e) {
            return now()->toIso8601String();
        }
    }

    private function generateSitemaps(): void
    {
        $baseUrl = $this->sitemapBaseUrl();
        $dir = $this->sitemapStorageDir();

        File::ensureDirectoryExists($dir);

        $type = collect(get_module())
            ->where('active', true)
            ->where('public', true)
            ->where('web.detail', true);

        if (config('modules.multisite_enabled')) {
            $disallowedModules = app()->bound('tenant') ? (app('tenant')->modules ?? []) : [];
            if (is_string($disallowedModules)) {
                $disallowedModules = json_decode($disallowedModules, true) ?? [];
            }
            if (is_array($disallowedModules) && count($disallowedModules) > 0) {
                $type = $type->whereNotIn('name', $disallowedModules);
            }
        }

        $typeNames = $type->pluck('name')->filter()->values()->all();

        $post = Post::whereIn('type', $typeNames)
            ->published()
            ->select('updated_at', 'url', 'type');
        if (config('modules.multisite_enabled') && is_main_domain()) {
            $post = $post->where('tenant_id', app('tenant')->id);
        }
            $post = $post->get();

        $lastmod = $post->max('updated_at');
        $lastmodIso = $lastmod ? $this->formatSitemapDate($lastmod) : $this->formatSitemapDate(now());

        $type_index = [
            [
                'loc' => $baseUrl . '/',
                'priority' => '1.0',
                'lastmod' => $lastmodIso,
            ]
        ];

        foreach ($type as $row) {
            if ($row->web->index) {
                $lst = $post->where('type', $row->name)->sortByDesc('updated_at')->first();
                $type_index[] = [
                    'loc' => $baseUrl . '/' . ltrim((string) $row->name, '/'),
                    'priority' => '0.80',
                    'lastmod' => $lst?->updated_at ? $this->formatSitemapDate($lst->updated_at) : $lastmodIso,
                ];
            }
        }

        $post_index = [];
        foreach ($post as $row) {
            $post_index[] = [
                'loc' => $baseUrl . '/' . ltrim((string) $row->url, '/'),
                'priority' => $row->type == 'page' ? '0.64' : '0.80',
                'lastmod' => $this->formatSitemapDate($row->updated_at),
            ];
        }

        $tagQuery = Tag::whereStatus('publish')
            ->whereHas('posts', function ($q) use ($typeNames) {
                $q->published();
                if (!empty($typeNames)) {
                    $q->whereIn('type', $typeNames);
                }
                if (config('modules.multisite_enabled') && is_main_domain() && app()->bound('tenant') && app('tenant')) {
                    $q->where('tenant_id', app('tenant')->id);
                }
            });
        $tags = $tagQuery->select('id', 'name', 'slug', 'url', 'updated_at')->get();

        $tag_index = [];
        foreach ($tags as $tag) {
            $tagPath = !empty($tag->url) ? (string) $tag->url : ('tags/' . ($tag->slug ?: $tag->name));
            if (!str_starts_with(ltrim($tagPath, '/'), 'tags/')) {
                $tagPath = 'tags/' . ltrim($tagPath, '/');
            }
            $tag_index[] = [
                'loc' => $baseUrl . '/' . ltrim($tagPath, '/'),
                'priority' => '0.64',
                'lastmod' => $tag->updated_at ? $this->formatSitemapDate($tag->updated_at) : $lastmodIso,
            ];
        }

        // Custom sitemaps dari add_to_sitemap(...) yang didaftarkan di modules.blade.php
        $custom_sitemaps = function_exists('get_custom_sitemaps') ? get_custom_sitemaps() : config('modules.custom_sitemaps', []);
        $custom_index = [];
        if (is_array($custom_sitemaps)) {
            foreach ($custom_sitemaps as $cItem) {
                if (!empty($cItem['loc'])) {
                    $loc = trim($cItem['loc']);
                    if (!preg_match('/^https?:\/\//i', $loc)) {
                        $loc = $baseUrl . '/' . ltrim($loc, '/');
                    }
                    $custom_index[] = [
                        'loc' => $loc,
                        'priority' => isset($cItem['priority']) ? (string) $cItem['priority'] : '0.80',
                        'lastmod' => !empty($cItem['lastmod']) ? $this->formatSitemapDate($cItem['lastmod']) : $lastmodIso,
                    ];
                }
            }
        }

        $urls = array_merge($type_index, $post_index, $tag_index, $custom_index);
        $chunkedUrls = array_chunk($urls, 50000);
        $sitemaps = [];

        foreach ($chunkedUrls as $index => $chunk) {
            $filename = "sitemap_" . ($index + 1) . ".xml";
            $sitemapContent = view('cms::layouts.sitemap-xml', ['urls' => $chunk])->render();
            $sitemapContentWithDeclaration = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $sitemapContent;
            File::put($dir . DIRECTORY_SEPARATOR . $filename, $sitemapContentWithDeclaration);

            $sitemaps[] = [
                'loc' => $baseUrl . '/' . $filename,
                'lastmod' => now()->toIso8601String(),
            ];
        }

        $sitemapIndexContent = view('cms::layouts.sitemap-index', ['sitemaps' => $sitemaps])->render();
        $sitemapIndexWithDeclaration = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . $sitemapIndexContent;
        File::put($dir . DIRECTORY_SEPARATOR . 'sitemap.xml', $sitemapIndexWithDeclaration);
    }

    public function sitemap_xml()
    {
        abort_if(get_option('allow_search_engine')=='N', 404);
        abort_if(function_exists('is_custom_web_route_matched') && is_custom_web_route_matched(), 404);
        $this->cleanupPublicSitemaps();

        $hostKey = $this->sitemapHostKey();
        $dir = $this->sitemapStorageDir();
        $path = $dir . DIRECTORY_SEPARATOR . 'sitemap.xml';

        Cache::remember("sitemap:{$hostKey}", 60, function () {
            $this->generateSitemaps();
            return true;
        });

        if (!File::exists($path)) {
            $this->generateSitemaps();
        }

        return response(File::get($path))
            ->header('Content-Type', 'application/xml');
    }

    public function sitemap_part($part)
    {
        abort_if(get_option('allow_search_engine')=='N', 404);
        abort_if(function_exists('is_custom_web_route_matched') && is_custom_web_route_matched(), 404);
        $this->cleanupPublicSitemaps();

        $part = (int) $part;
        abort_if($part < 1, 404);

        $hostKey = $this->sitemapHostKey();
        $dir = $this->sitemapStorageDir();
        $path = $dir . DIRECTORY_SEPARATOR . "sitemap_{$part}.xml";

        Cache::remember("sitemap:{$hostKey}", 60, function () {
            $this->generateSitemaps();
            return true;
        });

        if (!File::exists($path)) {
            $this->generateSitemaps();
        }

        abort_if(!File::exists($path), 404);

        return response(File::get($path))
            ->header('Content-Type', 'application/xml');
    }

    public function validate_file(\Illuminate\Http\Request $request)
    {
        if (!$request->hasFile('file')) {
            return Response::json(['success' => false, 'message' => 'Tidak ada file.']);
        }

        $file = $request->file('file');

        if (is_array($file)) {
            $file = $file[0]; // If array of files, just check the first one for simplicity, or we can loop. Client will send one by one.
        }

        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();
        $accept = $request->input('accept');

        // 1. Validasi Global (Selalu Berjalan Pertama)
        $allowedExts = function_exists('flc_ext') ? flc_ext() : explode(',', get_option('allow_file_type') ?? '');
        $allowedMimesRaw = function_exists('allow_mime') ? allow_mime() : '';
        $allowedMimes = is_array($allowedMimesRaw) ? $allowedMimesRaw : explode(',', $allowedMimesRaw);
        // Bersihkan whitespace dari array mimes
        $allowedMimes = array_map('trim', $allowedMimes);

        if (!empty($allowedExts) && !in_array($ext, $allowedExts)) {
            return Response::json(['success' => false, 'message' => 'Ekstensi file diblokir oleh keamanan sistem.']);
        }
        if (!empty($allowedMimes) && !in_array($mime, $allowedMimes)) {
            return Response::json(['success' => false, 'message' => 'Tipe MIME file diblokir oleh keamanan sistem.']);
        }

        // 2. Validasi Spesifik (Atribut Accept) telah dipindahkan ke sisi client-side
        // untuk menghemat bandwidth. Server hanya fokus pada keamanan global.
        // 3. Validasi Ukuran & Tipe File (Skip isi teks jika lebih dari 5MB atau file biner)
        $binaryExts = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'mp3', 'zip', 'rar', 'doc', 'docx', 'xls', 'xlsx'];
        if ($file->getSize() > 5 * 1024 * 1024 || in_array($ext, $binaryExts)) {
            return Response::json(['success' => true]);
        }

        // 4. Validasi Isi Kode Berbahaya
        $content = file_get_contents($file->getRealPath());
        $dangerousStrings = \Leazycms\Web\Middleware\RateLimit::DANGEROUS_FUNCTIONS;

        foreach ($dangerousStrings as $str) {
            if (stripos($content, $str) !== false) {
                return Response::json(['success' => false, 'message' => 'File ditolak karena mengandung pola mencurigakan: ' . $str]);
            }
        }

        return Response::json(['success' => true]);
    }

    public function refresh_captcha()
    {
        if(!request()->ajax()){
            abort('404');
        }
        $newToken = \Illuminate\Support\Str::random(16);
        session(['captcha_token' => $newToken]);
        return Response::json([
            'status' => 'success',
            'token' => $newToken,
            'url' => url('captcha-image/' . $newToken . '.webp'),
            // Halaman yang di-cache membawa token lama, jadi formulirnya meminta yang baru di sini
            'csrf' => csrf_token(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function generate_captcha($session = null)
    {
        if(!request()->headers->get('referer')){
            abort('404');
        }
        $validToken = session('captcha_token');

        // Jika token tidak cocok / file webp sembarang dipanggil, tolak dengan 404!
        if (empty($session) || empty($validToken) || $session !== $validToken) {
            abort(404);
        }

        $characters = '23456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $code = '';
        for ($i = 0; $i < 5; $i++) {
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }

        session(['captcha_code' => $code]);

        $width = 130;
        $height = 40;
        $image = imagecreatetruecolor($width, $height);

        $bgColor = imagecolorallocate($image, 245, 247, 250);
        $textColor = imagecolorallocate($image, 229, 9, 20);
        $noiseColor = imagecolorallocate($image, 180, 190, 200);
        $lineColor = imagecolorallocate($image, 220, 100, 110);

        imagefilledrectangle($image, 0, 0, $width, $height, $bgColor);

        for ($i = 0; $i < 80; $i++) {
            imagesetpixel($image, rand(0, $width), rand(0, $height), $noiseColor);
        }

        for ($i = 0; $i < 4; $i++) {
            imageline($image, rand(0, $width), rand(0, $height), rand(0, $width), rand(0, $height), $lineColor);
        }

        $fontPath = public_path('backend/fonts/captcha.ttf');
        if (file_exists($fontPath)) {
            for ($i = 0; $i < strlen($code); $i++) {
                $angle = rand(-15, 15);
                $x = 12 + ($i * 22);
                $y = rand(26, 32);
                @imagettftext($image, 18, $angle, $x, $y, $textColor, $fontPath, $code[$i]);
            }
        } else {
            for ($i = 0; $i < strlen($code); $i++) {
                $x = 15 + ($i * 22);
                $y = rand(10, 14);
                imagestring($image, 5, $x, $y, $code[$i], $textColor);
            }
        }

        ob_start();
        imagepng($image);
        $imageData = ob_get_clean();
        imagedestroy($image);

        return Response::make($imageData)
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }
}
