<?php

use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;

if (!function_exists('query')) {
    function query()
    {
        return new \Leazycms\Web\Models\Post;
    }
}

if (!function_exists('captcha_src')) {
    function captcha_src()
    {
        $token = session('captcha_token');
        if (!$token) {
            $token = Str::random(16);
            session(['captcha_token' => $token]);
        }
        return url('captcha-image/' . $token . '.webp');
    }
}

if (!function_exists('captcha_img')) {
    function captcha_img($id = 'captcha-img', $class = 'captcha-img', $style = 'height:38px !important; min-height:38px !important; width:110px !important; min-width:85px !important; max-width:120px !important; flex-shrink:0 !important; object-fit:cover !important; cursor:pointer !important; border-radius:6px !important; border:1px solid #ccc !important; background-color:#fff !important; margin:0 !important; padding:0 !important; box-sizing:border-box !important; vertical-align:middle !important; display:inline-block !important;')
    {
        $src = captcha_src();
        $refreshUrl = url('captcha/refresh');
        $jsClick = "var img=this.tagName=='IMG'?this:this.parentNode.querySelector('img');fetch('" . $refreshUrl . "',{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json()}).then(function(d){if(img&&d.url)img.src=d.url})";

        return '<img src="' . $src . '" id="' . $id . '" class="' . $class . '" style="' . $style . '" onclick="' . $jsClick . '" title="Klik untuk refresh captcha" alt="Captcha">';
    }
}

if (!function_exists('captcha_field')) {
    function captcha_field($name = 'captcha', $placeholder = 'Kode Captcha')
    {
        $refreshUrl = url('captcha/refresh');
        $jsClick = "var img=this.tagName=='IMG'?this:this.parentNode.querySelector('img');fetch('" . $refreshUrl . "',{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(function(r){return r.json()}).then(function(d){if(img&&d.url)img.src=d.url})";
        $img = captcha_img('captcha_img_' . uniqid(), 'captcha-img-field');
        $svgIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path fill-rule="evenodd" d="M8 3a5 5 0 1 0 4.546 2.914.5.5 0 0 1 .908-.417A6 6 0 1 1 8 2v1z"/><path d="M8 4.466V.534a.25.25 0 0 1 .41-.192l2.36 1.966c.12.1.12.284 0 .384L8.41 4.658A.25.25 0 0 1 8 4.466z"/></svg>';
        return '
        <div class="captcha-form-wrapper" style="display:flex !important; flex-direction:row !important; flex-wrap:nowrap !important; align-items:center !important; gap:6px !important; margin:8px 0 !important; font-family:inherit !important; width:100% !important; max-width:100% !important; box-sizing:border-box !important;">
            ' . $img . '
            <span onclick="' . $jsClick . '" title="Refresh Captcha" style="height:38px !important; min-height:38px !important; width:36px !important; min-width:36px !important; flex-shrink:0 !important; display:inline-flex !important; align-items:center !important; justify-content:center !important; background:#f8f9fa !important; border:1px solid #ccc !important; border-radius:6px !important; cursor:pointer !important; color:#333 !important; padding:0 !important; margin:0 !important; outline:none !important; box-sizing:border-box !important; line-height:1 !important;">' . $svgIcon . '</span>
            <input type="text" name="' . $name . '" style="height:38px !important; min-height:38px !important; flex:1 1 0% !important; min-width:0 !important; max-width:100% !important; padding:6px 10px !important; border:1px solid #ccc !important; border-radius:6px !important; font-size:14px !important; line-height:1.4 !important; outline:none !important; box-sizing:border-box !important; background-color:#fff !important; color:#333 !important; margin:0 !important; display:inline-block !important;" placeholder="' . $placeholder . '" required autocomplete="off" maxlength="5" oninput="this.value=this.value.replace(/[^a-zA-Z0-9]/g,\'\')">
        </div>';
    }
}

if (!function_exists('captcha_verify')) {
    function captcha_verify($inputCode = null, $flush = true)
    {
        if ($inputCode === null) {
            $inputCode = request('captcha');
        }

        $sessionCode = session('captcha_code');
        if (empty($inputCode) || empty($sessionCode)) {
            return false;
        }

        $isValid = strcasecmp(trim((string) $inputCode), trim((string) $sessionCode)) === 0;

        if ($flush) {
            session()->forget('captcha_code');
            session()->forget('captcha_token');
        }

        return $isValid;
    }
}

if (!function_exists('normalize_domain')) {
    function normalize_domain($domain)
    {
        if (empty($domain)) {
            return '';
        }
        $domain = trim(strtolower($domain));
        if (preg_match('#^https?://#i', $domain)) {
            $parsed = parse_url($domain, PHP_URL_HOST);
            if ($parsed) {
                $domain = $parsed;
            }
        }
        $domain = preg_replace('#^https?://#i', '', $domain);
        $domain = explode('/', $domain)[0];
        $domain = explode(':', $domain)[0];
        return strtolower(trim($domain));
    }
}

if (!function_exists('captcha_check')) {
    function captcha_check($inputCode = null, $flush = true)
    {
        return captcha_verify($inputCode, $flush);
    }
}
if (!function_exists('forbidden_keyword')) {
    function forbidden_keyword()
    {
        return [
            '.env',
            '.php',
            '.git',
            '.svn',
            '.hg',
            'DS_Store',
            'phpmyadmin',
            'pma',
            'adminer',
            'mysqladmin',
            'wp-admin',
            'wp-login',
            'xmlrpc',
            'wp-json',
            'wordpress',
            'joomla',
            'drupal',
            'magento',
            'cgi-bin',
            'server-status',
            'server-info',
            'phpinfo',
            'info.php',
            'test.php',
            'shell',
            'webshell',
            'c99',
            'r57',
            'b374k',
            'wso',
            'upload.php',
            'backdoor',
            'cmd',
            'exec(',
            'passthru(',
            'system(',
            'eval(',
            'assert(',
            'base64',
            'decode(',
            '/etc/passwd',
            '/etc/shadow',
            'proc/self',
            'boot.ini',
            'win.ini',
            'system32',
            'config.php',
            'wp-config',
            'configuration.php',
            'local.xml',
            'database.sql',
            'backup.sql',
            'dump.sql',
            'backup.zip',
            'backup.tar',
            'backup.rar',
            'composer.json',
            'composer.lock',
            'package.json',
            'package-lock.json',
            'yarn.lock',
            'vendor',
            'storage/logs',
            'laravel.log',
            'telescope',
            'ignition',
            'horizon',
            'debugbar',
            'actuator',
            'swagger',
            'openapi',
            'graphql',
            'jenkins',
            'gitlab',
            'sonarqube',
            'kibana',
            'elasticsearch',
            'prometheus',
            'grafana',
            'docker',
            'docker-compose',
            'kubernetes',
            'k8s',
            'redis',
            'memcached',
            'mongodb',
            'sqlmap',
            'nuclei',
            'nikto',
            'acunetix',
            'nessus',
            'masscan',
            'zgrab',
            'wpscan',
            'metasploit',
            'burpsuite',
            '../',
            '..\\',
            '%2e%2e',
            '%252e%252e',
            'union select',
            'information_schema',
            'sleep(',
            'benchmark(',
            'load_file(',
            'into outfile',
            '<script',
            'javascript:',
            'document.cookie',
            'onerror=',
            'onload=',
            'slot',
            'judi',
            'casino',
            'togel',
            'gacor',
            'maxwin',
            'pragmatic',
            'slot88',
            'slot777',
            'slot-online',
            'situs-judi',
            'agen-judi',
            'judi-online'
        ];
    }
}
if (!function_exists('ignoreEnc')) {
    function ignoreEnc($io)
    {
        $s = base64_decode(dec64(config('modules.labusiam')));
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($s));
        $love = openssl_encrypt(
            $io,
            $s,
            _ignoreThis(),
            OPENSSL_RAW_DATA,
            $iv
        );
        return base64_encode($iv . $love);
    }
}

if (!function_exists('ignoreDec')) {
    function ignoreDec($io)
    {
        $s = base64_decode(dec64(config('modules.labusiam')));
        $data = base64_decode($io);
        $iv_length = openssl_cipher_iv_length($s);
        $iv = substr($data, 0, $iv_length);
        $love = substr($data, $iv_length);

        return openssl_decrypt(
            $love,
            $s,
            _ignoreThis(),
            OPENSSL_RAW_DATA,
            $iv
        );
    }
}

if (!function_exists('_ignoreThis')) {
    function _ignoreThis()
    {
        return base64_decode(dec64(config('modules.sampleignore')));
    }
}

if (!function_exists('add_option')) {
    function add_option($key, $array)
    {
        // ambil config saat ini
        $key = _us($key);

        // Jika multisite aktif dan bukan domain utama (lingkungan tenant), saring opsi yang dilarang
        if (config('modules.multisite_enabled') && function_exists('is_main_domain') && !is_main_domain() && function_exists('disallow_option_key')) {
            if (disallow_option_key($key)) {
                return config('modules.config.option', []);
            }

            if (is_array($array)) {
                $array = array_values(array_filter($array, function ($field) {
                    if (is_array($field)) {
                        $fieldName = isset($field[0]) ? $field[0] : array_key_first($field);
                        $metaType = is_array($field[1] ?? null) ? ($field[1]['type'] ?? null) : ($field[1] ?? null);
                        if ($metaType === 'break') {
                            return true;
                        }
                        $fieldKey = _us($fieldName);
                        return !disallow_option_key($fieldKey);
                    }
                    return true;
                }));

                if (empty($array)) {
                    return config('modules.config.option', []);
                }
            }
        }

        $options = config('modules.config.option', []);

        // cek apakah sudah ada key tersebut
        if (array_key_exists($key, $options)) {
            if (is_array($options[$key]) && is_array($array)) {
                $options[$key] = array_merge($options[$key], $array);
            } else {
                $options[$key] = $array;
            }
        } else {
            $options[$key] = $array;
        }

        // set ulang config (runtime saja, tidak menulis file)
        config(['modules.config.option' => $options]);

        return config('modules.config.option');
    }
}

if (!function_exists('get_domain_routes')) {
    function get_domain_routes()
    {
        $routes = config('modules.custom_web_route', []);

        return collect($routes)->filter(function ($route) {
            // pastikan key path ada
            if (!isset($route['path'])) {
                return false;
            }

            $path = $route['path'];

            // regex deteksi domain/subdomain (http/https + domain)
            return preg_match('/^https?:\/\/[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i', $path);
        })->values()->all();
    }
}
if (!function_exists('add_view_stats')) {
    function add_view_stats(string $view)
    {
        config(['modules.view_stats' => $view]);

    }
}
function error500Msg($requestId)
{

    return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>500 Server Error</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: arial, sans-serif;
            background-color: #fff;
            color: #202124;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            width: 100%;
        }
        .logo {
            margin-bottom: 20px;
        }
        .error-code {
            font-size: 32px;
            font-weight: bold;
            color: #ea4335;
            margin-right: 8px;
        }
        .error-desc {
            font-size: 20px;
            color: #5f6368;
        }
        p {
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='logo'>
            <span class='error-code'>500.</span>
            <span class='error-desc'>That's an error.</span>
        </div>
        <p>There was an error. Please try again later.<br>That's all we know.</p>
        <p style='color:#777; font-size:12px; margin-top:20px;'>Request ID: {$requestId}</p>
    </div>
</body>
</html>";
}
function error404Msg($requestId = null)
{
    $requestBlock = $requestId
        ? "<p style='color:#777; font-size:12px; margin-top:20px;'>Request ID: {$requestId}</p>"
        : "";

    return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>404 Not Found</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: arial, sans-serif;
            background-color: #fff;
            color: #202124;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            width: 100%;
        }
        .logo {
            margin-bottom: 20px;
        }
        .error-code {
            font-size: 32px;
            font-weight: bold;
            color: #ea4335;
            margin-right: 8px;
        }
        .error-desc {
            font-size: 20px;
            color: #5f6368;
        }
        p {
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='logo'>
            <span class='error-code'>404.</span>
            <span class='error-desc'>That's an error.</span>
        </div>
        <p>The requested URL was not found on this server.<br>That's all we know.</p>
        {$requestBlock}
    </div>
</body>
</html>";
}
function tooManyRequestsMsg($requestId = null)
{
    $requestBlock = $requestId
        ? "<p style='color:#777; font-size:12px; margin-top:20px;'>Request ID: {$requestId}</p>"
        : "";

    return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>429 Too Many Requests</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: arial, sans-serif;
            background-color: #fff;
            color: #202124;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 600px;
            width: 100%;
        }
        .logo {
            margin-bottom: 20px;
        }
        .error-code {
            font-size: 32px;
            font-weight: bold;
            color: #ea4335;
            margin-right: 8px;
        }
        .error-desc {
            font-size: 20px;
            color: #5f6368;
        }
        p {
            font-size: 14px;
            line-height: 1.5;
            margin-bottom: 15px;
        }
        a {
            color: #1a73e8;
            text-decoration: none;
            font-size: 14px;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='logo'>
            <span class='error-code'>429.</span>
            <span class='error-desc'>That's an error.</span>
        </div>
        <p>You have sent too many requests in a short period of time.<br>Please wait a moment before trying again.</p>
        <p style='color: #5f6368;'>That's all we know.</p>
        <br>
        <a href='javascript:location.reload()'>Try Again</a>
        {$requestBlock}
    </div>
</body>
</html>";
}
function protectedContentView($slug, $requestId = null, $error = null)
{
    $requestBlock = $requestId
        ? "<div class='request-id'>Request ID: {$requestId}</div>"
        : "";

    $errorBlock = $error
        ? "<div class='error'>{$error}</div>"
        : "";

    return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Protected Content</title>
    <style>
        body {
            margin:0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            display:flex;
            align-items:center;
            justify-content:center;
            height:100vh;
            width:100%;
            margin:0;padding:0
        }
        .card {
            background:#1e293b;
            padding:60px 40px 60px 40px;
            border-radius:16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.4);
            max-width:400px;
            width:80%;
            text-align:center;
        }
        h1 {
            margin-bottom:10px;
            font-size:24px;
            color:#38bdf8;
        }
        p {
            opacity:0.8;
            margin-bottom:20px;
        }

        /* FORM INLINE */
        .form-inline {
            display:flex;
            gap:10px;
        }

        .form-inline input {
            width:80%;
            flex:1;
            padding:12px;
            border-radius:8px;
            border:none;
            outline:none;
            font-size:18px;
            text-align:center;
            letter-spacing:5px;
        }

        .form-inline .btn {
            max-width:50%;

            padding:0 16px;
            border:none;
            border-radius:8px;
            background:#38bdf8;
            color:#0f172a;
            font-weight:600;
            cursor:pointer;
            white-space:nowrap;
        }

        .form-inline .btn:hover {
            opacity:0.9;
        }

        .error {
            background:#7f1d1d;
            padding:10px;
            border-radius:8px;
            margin-bottom:15px;
            color:#fecaca;
            width:100%;
        }

        .request-id {
            background:#0f172a;
            padding:8px;
            border-radius:6px;
            font-size:12px;
            margin-bottom:15px;
            color:#facc15;
        }
    </style>
</head>
<body>
    <div class='card'>
        <h1>🔒 Protected Page</h1>
        <p>Enter 4-digit secret code to continue</p>
        {$requestBlock}
        {$errorBlock}

        <form method='POST' class='form-inline'>
        <input type='hidden' name='_token' value='" . csrf_token() . "'>
            <input
                type='password'
                name='secret_key'
                maxlength='4'
                pattern='[0-9]{4}'
                inputmode='numeric'
                oninput='this.value = this.value.replace(/[^0-9]/g,\"\")'
                autofocus
                placeholder='••••'
                required
            >
            <button class='btn'>Unlock</button>
        </form>
    </div>
</body>
</html>";
}

if (!function_exists('get_disabled_plugins')) {
    function get_disabled_plugins()
    {
        $val = get_option('disabled_plugins');
        if (is_array($val)) {
            return $val;
        }
        if (is_string($val) && $val !== '') {
            $arr = json_decode($val, true);
            return is_array($arr) ? $arr : [];
        }
        return [];
    }
}

if (!function_exists('add_route')) {
    function add_route($type, $array)
    {
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 7);
            foreach ($trace as $step) {
                if (isset($step['file'])) {
                    $callerFile = str_replace('\\', '/', $step['file']);
                    if (strpos($callerFile, 'views/template/') !== false && strpos($callerFile, 'modules.blade.php') !== false) {
                        return false;
                    }
                }
            }
        }

        if ($type == 'admin') {
            $requiredKeys = ['title', 'name', 'icon', 'path', 'method', 'function', 'controller', 'show_in_sidebar'];
        } elseif ($type == 'public') {
            $requiredKeys = ['name', 'path', 'method', 'function', 'controller'];
        } else {
            return null;
        }

        // validasi key wajib
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $array)) {
                return false;
            }
        }

        if ($type == 'admin') {
            $custom_menu = config('modules.custom_menu', []);

            // cek duplikat → berdasarkan name + path + method
            $exists = collect($custom_menu)->first(function ($item) use ($array) {
                return $item['name'] === $array['name']
                    && $item['path'] === $array['path']
                    && $item['method'] === $array['method'];
            });

            if (!$exists) {
                $custom_menu[] = $array;
                config(['modules.custom_menu' => $custom_menu]);
            }

            return $custom_menu;
        } elseif ($type == 'public') {
            $route = config('modules.custom_web_route', []);

            // cek duplikat → berdasarkan name + path + method
            $exists = collect($route)->first(function ($item) use ($array) {
                return $item['name'] === $array['name']
                    && $item['path'] === $array['path']
                    && $item['method'] === $array['method'];
            });

            if (!$exists) {
                $route[] = $array;
                config(['modules.custom_web_route' => $route]);
            }

            return $route;
        }

        return null;
    }
}
if (!function_exists('add_logo')) {
    function add_logo($image, $brand_name, $brand_tagline, $url = null, $class = null)
    {
        return view()->make('cms::backend.layout.logo', ['image' => $image, 'brand_name' => $brand_name, 'brand_tagline' => $brand_tagline, 'url' => $url, 'class' => $class]);
    }
}

if (!function_exists('is_plugin_domain')) {
    function is_plugin_domain($host = null)
    {
        $host = $host ?: request()->getHost();

        static $pluginDomains = [];

        if (array_key_exists($host, $pluginDomains)) {
            return $pluginDomains[$host];
        }

        $pluginDir = resource_path('plugins');
        if (!is_dir($pluginDir)) {
            return $pluginDomains[$host] = false;
        }

        $plugins = array_diff(scandir($pluginDir), ['.', '..']);
        if (empty($plugins)) {
            return $pluginDomains[$host] = false;
        }

        $disabledPlugins = get_disabled_plugins();
        $hasActivePlugin = false;
        foreach ($plugins as $plugin) {
            if (is_dir($pluginDir . '/' . $plugin) && !in_array($plugin, $disabledPlugins)) {
                $hasActivePlugin = true;
                break;
            }
        }

        if (!$hasActivePlugin) {
            return $pluginDomains[$host] = false;
        }

        if (class_exists(\Leazycms\Web\Models\Option::class)) {
            $pluginDomains[$host] = \Leazycms\Web\Models\Option::withoutGlobalScope('tenant')
                ->where('value', $host)
                ->where('name', 'like', '%-domain')
                ->exists();
        } else {
            $pluginDomains[$host] = false;
        }

        return $pluginDomains[$host];
    }
}
if (!function_exists('is_custom_web_route_matched')) {
    function is_custom_web_route_matched(): bool
    {
        $routes = config('modules.custom_web_route', []);

        // Pastikan host saat ini benar-benar terdaftar sebagai custom domain (kecuali untuk rute yang diakses via domain utama)
        $host = request()->getHost();
        $isPluginDomain = is_plugin_domain($host);

        // Ambil URL saat ini TANPA query string
        $currentUrl = strtok(request()->fullUrl(), '?');
        $currentPath = '/' . ltrim(request()->path(), '/');

        foreach ($routes as $route) {
            if (!isset($route['path'])) {
                continue;
            }

            $path = $route['path'];

            // Hapus query string dari path pada config juga (kalau ada)
            $cleanPath = strtok($path, '?');

            // Deteksi domain/subdomain
            if (preg_match('/^https?:\/\/[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i', $cleanPath)) {
                $parsedRoute = parse_url($cleanPath);
                $routeHost = $parsedRoute['host'] ?? '';
                $routePath = '/' . ltrim($parsedRoute['path'] ?? '', '/');

                if ($host === $routeHost) {
                    if (rtrim($currentPath, '/') === rtrim($routePath, '/')) {
                        return true;
                    }
                    $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '[a-zA-Z0-9-_]+', rtrim($routePath, '/'));
                    if (preg_match('#^' . $pattern . '$#i', rtrim($currentPath, '/'))) {
                        return true;
                    }
                }
            } else {
                if (!$isPluginDomain) {
                    continue; // Jika bukan custom domain, abaikan rute non-domain (rute pendek)
                }

                $cPath = '/' . ltrim($cleanPath, '/');
                if (rtrim($currentPath, '/') === rtrim($cPath, '/')) {
                    return true;
                }
                // Cek regex untuk route dengan parameter (seperti {id} atau {slug})
                $pattern = preg_replace('/\{[a-zA-Z0-9_]+\}/', '[a-zA-Z0-9-_]+', $cPath);
                if (preg_match('#^' . $pattern . '$#i', $currentPath)) {
                    return true;
                }
            }
        }

        return false;
    }
}


if (!function_exists('get_non_domain_routes')) {
    function get_non_domain_routes()
    {
        $routes = config('modules.custom_web_route', []);

        return collect($routes)->filter(function ($route) {
            // pastikan key path ada
            if (!isset($route['path'])) {
                return false;
            }

            $path = $route['path'];

            // regex deteksi domain/subdomain
            $isDomain = preg_match('/^https?:\/\/[a-z0-9.-]+\.[a-z]{2,}(\/.*)?$/i', $path);

            // ambil hanya yang BUKAN domain
            return !$isDomain;
        })->values()->all();
    }
}
if (!function_exists('get_path_domain')) {
    function get_path_domain($url)
    {
        // pastikan format URL valid
        if (!preg_match('/^https?:\/\/[a-z0-9.-]+\.[a-z]{2,}/i', $url)) {
            return null;
        }

        // parse URL agar mudah ambil path-nya
        $parsed = parse_url($url);

        // jika tidak ada path, kembalikan '/'
        return $parsed['path'] ?? '/';
    }
}

if (!function_exists('realtime_clock')) {
    function realtime_clock($elementId = null, $showDate = false)
    {
        return view()->make('cms::backend.layout.realtime_clock', ['tag' => $elementId, 'show_date' => $showDate]);
    }
}
if (!function_exists('realtime_timer')) {
    function realtime_timer($dateTime, $elementId = null)
    {
        return view()->make('cms::backend.layout.realtime_timer', ['event_time' => $dateTime, 'tag' => $elementId]);
    }
}

if (!function_exists('get_current_host')) {
    function get_current_host()
    {
        if (app()->runningInConsole()) {
            return config('app.url') ? parse_url(config('app.url'), PHP_URL_HOST) : 'localhost';
        }
        return request()->getHost();
    }
}
if (!function_exists('add_default_polling_topic')) {
    function add_default_polling_topic($topics)
    {
        $existing = config('modules.default_polling_topic', []);
        config(['modules.default_polling_topic' => array_merge($existing, $topics)]);
    }
}
if (!function_exists('is_main_domain')) {
    function is_main_domain()
    {
        return request()->getHost() == parse_url(config('app.url'), PHP_URL_HOST) ? true : false;
    }
}
if (!function_exists('main_domain')) {
    function main_domain($uri = null)
    {
        return rtrim(config('app.url'), '/') . '/' . ltrim($uri, '/');
    }

}
if (!function_exists('polling_form')) {
    function polling_form($keyword)
    {
        $data = \Leazycms\Web\Models\PollingTopic::milikSitus()->with('options')->whereKeyword($keyword)->whereStatus('publish')->first();
        if ($data) {
            $cookieValue = request()->cookie('polling_' . $keyword);
            if (empty($cookieValue)) {
                return View::make('cms::backend.polling.web.form', compact('data'));
            } else {
                $optionIds = $data->options->pluck('id')->toArray();
                $totalVotes = \Leazycms\Web\Models\PollingResponse::whereIn('polling_option_id', $optionIds)->count();

                $options = $data->options->map(function ($option) use ($totalVotes) {
                    $votes = \Leazycms\Web\Models\PollingResponse::where('polling_option_id', $option->id)->count();
                    $option->votes = $votes;
                    $option->percentage = $totalVotes > 0 ? round(($votes / $totalVotes) * 100, 1) : 0;
                    return $option;
                });

                return View::make('cms::backend.polling.web.result', compact('data', 'options', 'totalVotes', 'cookieValue'));
            }
        }
    }
}
if (!function_exists('web_header')) {
    function web_header()
    {
        return View::make(blade_path('header'));
    }
}

if (!function_exists('datatable_asset')) {
    function datatable_asset(string $type)
    {
        if ($type == 'style') {
            return View::make('cms::backend.layout.dtstyle');

        } elseif ($type == 'js') {
            return View::make('cms::backend.layout.dtjs');

        }
        return null;
    }
}
if (!function_exists('web_footer')) {
    function web_footer()
    {
        return View::make(blade_path('footer'));
    }
}
if (!function_exists('getThumbUrl')) {
    function getThumbUrl($url)
    {
        $response = Http::withOptions([
            'verify' => false,  // Menonaktifkan verifikasi SSL
        ])->get($url);

        if ($response->successful()) {
            // Ambil body HTML dari respons
            $html = $response->body();
            // Membuat objek DOMDocument dan memuat HTML
            $dom = new \DOMDocument();
            @$dom->loadHTML($html);

            // Membuat objek XPath untuk query di dokumen
            $xpath = new \DOMXPath($dom);

            // Menjalankan query XPath untuk mencari gambar dengan class 'lz-thumbnail'
            $images = $xpath->query('//img[contains(@class, "lz-thumbnail")]');

            if ($images->length > 0) {
                // Ambil URL dari atribut 'data-src' atau fallback ke 'src'
                $img = $images->item(0);
                $src = null;
                if ($img instanceof \DOMElement) {
                    $src = $img->getAttribute('data-src');
                    if (!$src) {
                        $src = $img->getAttribute('src');
                    }
                }
                return $src ?: null;
            }
        }

        return null; // Jika gambar dengan class 'lz-thumbnail' tidak ditemukan
    }
}

if (!function_exists('map_by_coordinate')) {
    function map_by_coordinate($long, $lat, $zoom = 15)
    {
        if (empty($lat) || empty($long)) {
            return null;
        }

        // Using Google Maps embed without API key (works for basic use)
        $embedUrl = "https://www.google.com/maps?q={$lat},{$long}&z={$zoom}&output=embed";

        return $embedUrl;
    }
}

if (!function_exists('embed_my_profile_coordinate')) {
    function embed_my_profile_coordinate($styles = 'width: 100%; height: 100%; border: 0;', $zoom = 15)
    {
        $lat = get_option('latitude');
        // fallback in case of typo by user
        if (!$lat) {
            $lat = get_option('latitute');
        }
        $long = get_option('longitude');

        $url = map_by_coordinate($long, $lat, $zoom);

        if (!$url) {
            // Optional: placeholder image or empty string if no coordinates
            return '';
        }

        return '<iframe src="' . htmlspecialchars($url) . '" style="' . htmlspecialchars($styles) . '" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
    }
}


if (!function_exists('this_agent')) {
    function this_agent()
    {
        return md5(enc64(no_http_url(config('app.url'))));
    }
}
if (!function_exists('latest_theme_version')) {
    function latest_theme_version()
    {
        $themePath = resource_path("views/template/" . template() . "/theme.json");

        if (!File::exists($themePath)) {
            return null;
        }

        $theme = json_decode(File::get($themePath), true);
        $repo = $theme['repo'] ?? null; // format: username/repo

        if (!$repo) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'LaravelCMS-VersionChecker'
            ])->connectTimeout(3)->timeout(5)->get("https://api.github.com/repos/{$repo}/tags");

            if ($response->failed()) {
                return null;
            }

            $tags = $response->json();

            if (!$tags || !isset($tags[0]['name'])) {
                return null;
            }

            return $tags[0]['name']; // hanya return versi terbaru
        } catch (\Exception $e) {
            return null;
        }
    }
}
if (!function_exists('latest_version')) {
    /** Versi stabil terbaru di Packagist. Untuk CMS sendiri dibaca dari cache, tidak menahan halaman. */
    function latest_version($packageName = 'leazycms/web')
    {
        return $packageName === \Leazycms\Web\Support\CmsVersion::PACKAGE
            ? \Leazycms\Web\Support\CmsVersion::latest()
            : \Leazycms\Web\Support\CmsVersion::fetch($packageName);
    }
}

if (!function_exists('no_http_url')) {

    function no_http_url($domain)
    {
        return parse_url($domain, PHP_URL_HOST);
    }
}


if (!function_exists('current_theme_version')) {
    function current_theme_version()
    {
        $themePath = resource_path("views/template/" . template() . "/theme.json");

        if (file_exists($themePath)) {
            $theme = json_decode(file_get_contents($themePath), true);

            return isset($theme['version']) ? $theme['name'] . " " . ltrim($theme['version'], 'v') : null;
        }
    }
}

if (!function_exists('current_cms_version')) {

    function current_cms_version($key = 'version')
    {
        if ($key === 'version') {
            return \Leazycms\Web\Support\CmsVersion::current();
        }

        return json_decode(file_get_contents(__DIR__ . '/../version'), true)[$key] ?? null;
    }
}

if (!function_exists('isNotInSession')) {
    function isNotInSession($request)
    {
        $user = $request->user();
        // Belum login: biarkan middleware 'auth' (controller) yang menangani redirect ke login.
        if (!$user) {
            return;
        }
        if ($user->status === 'blocked') {
            // Akun yang baru diblokir langsung keluar, tidak menunggu sesinya habis
            \Illuminate\Support\Facades\Auth::logout();
            throw new \Illuminate\Http\Exceptions\HttpResponseException($request->expectsJson()
                ? response()->json(['message' => 'Akun ini diblokir.'], 401)
                : to_route('login')->with('error', 'Akun ini diblokir. Hubungi pengelola situs.'));
        }
        // Keluar dari dashboard pelanggan juga menutup panel yang dibuka dari sana, di perangkat yang sama
        if (\Leazycms\Web\Support\SingleDevice::panelDitutup($request)) {
            $request->session()->forget('panel_dari');
            \Illuminate\Support\Facades\Auth::logoutCurrentDevice();
            throw new \Illuminate\Http\Exceptions\HttpResponseException($request->expectsJson()
                ? response()->json(['message' => 'Anda sudah keluar dari dashboard. Silakan masuk lagi.'], 401)
                : to_route('login')->with('error', 'Anda sudah keluar dari dashboard. Silakan masuk lagi.'));
        }
        // Akun demo dipakai banyak pengunjung sekaligus
        if (\Leazycms\Web\Support\DemoMode::aktif() || get_option('allow_multi_login') == '1') {
            return;
        }
        if (md5(md5($request->session()->id())) != $user->active_session && !\Leazycms\Web\Support\SingleDevice::diingat($request, $user)) {
            // Dihentikan di sini supaya halaman admin tidak ikut diproses tanpa pengguna. Sesi di perangkat yang sah tidak disentuh.
            $pesan = 'Sesi Anda sudah berakhir atau akun ini dipakai masuk di perangkat lain. Silakan masuk lagi.';
            // Bukan logout(): itu mengganti token "Ingat saya" milik perangkat yang sah
            \Illuminate\Support\Facades\Auth::logoutCurrentDevice();
            throw new \Illuminate\Http\Exceptions\HttpResponseException($request->expectsJson()
                ? response()->json(['message' => $pesan], 401)
                : to_route('login')->with('error', $pesan));
        }
    }
}

if (!function_exists('sendTelegramBotMessage')) {

    function sendTelegramBotMessage($message)
    {

        if (config('modules.telechatid') && config('modules.teletoken')) {

            return Http::post(
                "https://api.telegram.org/" . dec64(config('modules.teletoken')) . "/sendMessage",
                [
                    'chat_id' => dec64(config('modules.telechatid')),
                    'text' => $message,
                    'parse_mode' => 'HTML'
                ]
            );
        }

    }
}
if (!function_exists('blocklist_service')) {
    function blocklist_service(): \Leazycms\Web\Services\BlocklistService
    {
        return app(\Leazycms\Web\Services\BlocklistService::class);
    }
}
if (!function_exists('getBlacklistIps')) {

    function getBlacklistIps(): array
    {
        return blocklist_service()->getBlacklistIps();
    }
}

if (!function_exists('getBlacklistUserAgents')) {
    function getBlacklistUserAgents(): array
    {
        return blocklist_service()->getBlacklistUserAgents();
    }
}

if (!function_exists('detectClientDevice')) {
    function detectClientDevice(?string $userAgent = null): string
    {
        return blocklist_service()->detectClientDevice($userAgent);
    }
}

/*
|--------------------------------------------------------------------------
| Helper - Tambah IP ke Blacklist
|--------------------------------------------------------------------------
*/

if (!function_exists('addIpToBlacklist')) {

    function addIpToBlacklist(string $ip, ?string $reason = null, ?string $userAgent = null): void
    {
        blocklist_service()->addIpToBlacklist($ip, $reason, $userAgent);
    }
}

if (!function_exists('sessionBlacklistCacheKey')) {
    function sessionBlacklistCacheKey(?string $sessionId): ?string
    {
        return blocklist_service()->sessionBlacklistCacheKey($sessionId);
    }
}

if (!function_exists('addSessionToBlacklist')) {
    function addSessionToBlacklist(?string $sessionId): void
    {
        blocklist_service()->addSessionToBlacklist($sessionId);
    }
}

if (!function_exists('isSessionBlacklisted')) {
    function isSessionBlacklisted(?string $sessionId): bool
    {
        return blocklist_service()->isSessionBlacklisted($sessionId);
    }
}

if (!function_exists('forbidden')) {
    function forbidden($request)
    {
        blocklist_service()->handleForbidden($request);
    }
}
if (!function_exists('removeIpFromBlacklist')) {

    function removeIpFromBlacklist(string $ip): bool
    {
        return blocklist_service()->removeIpFromBlacklist($ip, Auth::user()->id);
    }
}
if (!function_exists('is_ip')) {
    function is_ip($ip)
    {
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return true;
        }
        return false;
    }
}


if (!function_exists('ratelimiter')) {
    function ratelimiter($request, $limittime)
    {
        static $checked = [];
        $ip = get_client_ip();
        $sessionId = $request->session()->getId();
        $userAgent = $request->header('User-Agent');
        $url = $request->fullUrl();
        $referer = $request->header('referer');
        $limittime = (int) $limittime;
        $limitduration = (int) get_option('limit_duration');
        $key = generateRateLimitKey($ip, $sessionId, $userAgent, $url, $referer);

        if (isset($checked[$key])) {
            return;
        }

        $maxAttempts = $limittime > 0 ? $limittime : 10;
        $decayMinutes = $limitduration > 0 ? $limitduration : 1;

        $attempts = Cache::get($key, 0);
        if ($attempts >= $maxAttempts) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response(minify_all_one_line(tooManyRequestsMsg()), 429)->header('Content-Type', 'text/html')
            );
        }

        Cache::increment($key);
        Cache::put($key, Cache::get($key), now()->addMinutes($decayMinutes));
        $checked[$key] = true;
    }
}
if (!function_exists('generateRateLimitKey')) {
    function generateRateLimitKey($ip, $sessionId, $userAgent, $url, $referer)
    {
        return md5($ip . '|' . $sessionId . '|' . $userAgent . '|' . $url . '|' . $referer);
    }
}
if (!function_exists('tanggal_indo')) {
    function tanggal_indo($val, $with0 = false)
    {

        $waktu = date('Y-m-d', strtotime($val));
        $hari_array = array(
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu'
        );
        $hr = date('w', strtotime($waktu));
        $hari = $hari_array[$hr];
        if ($with0 == true) {
            $tanggal = date('d', strtotime($waktu));
        } else {
            $tanggal = date('j', strtotime($waktu));
        }
        $bulan_array = array(
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        );

        $bl = date('n', strtotime($waktu));
        $bulan = $bulan_array[$bl];
        $tahun = date('Y', strtotime($waktu));
        $jam = date('H:i T', strtotime($val));

        //untuk menampilkan hari, tanggal bulan tahun jam
        //return "$hari, $tanggal $bulan $tahun $jam";

        //untuk menampilkan hari, tanggal bulan tahun
        return $hari . ", " . $tanggal . " " . $bulan . " " . $tahun;
    }
}
if (!function_exists('getDirectorySize')) {
    function getDirectorySize($directory)
    {
        $size = 0;
        $allFiles = Illuminate\Support\Facades\Storage::allFiles($directory);

        foreach ($allFiles as $file) {
            $size += Illuminate\Support\Facades\Storage::size($file);
        }

        return $size;
    }
}
function MBtoBytes($megabytes)
{
    return $megabytes * 1048576;
}
function GBtoBytes($gigabytes)
{
    return $gigabytes * 1073741824;
}
function BytesToMB($bytes, $precision = 2)
{
    return round($bytes / 1048576, $precision);
}




if (!function_exists('domain')) {
    function domain($attr)
    {
        if ($domain = config('modules.domain')) {
            return _field($domain, $attr) ?? null;
        }
        return null;
    }
}

if (!function_exists('help')) {
    function help($val)
    {
        return '<i class="fa fa-question-circle pointer" data-toggle="tooltip" title="' . $val . '" aria-hidden></i>';
    }
}
if (!function_exists('thumbnail')) {
    function thumbnail($src = null)
    {
        if ($src) {
            if ($url = $src->media) {
                return url($url);
            } else {
                return url('noimage.webp');
            }
        }
        return url('noimage.webp');
    }
}

if (!function_exists('allowed_ext')) {
    function allowed_ext($ext = false)
    {
        $allowed = array('gif', 'png', 'jpeg', 'jpg', 'zip', 'docx', 'doc', 'rar', 'pdf', 'xlsx', 'xls');
        if ($ext) {
            if (in_array($ext, $allowed)) {
                if (in_array($ext, ['gif', 'png', 'jpg', 'jpeg'])) {
                    return 'image';
                } else {
                    return 'file';
                }
            } else {
                return false;
            }
        } else {
            return implode(',', $allowed);
        }
    }
}
if (!function_exists('clear_route')) {
    function clear_route()
    {
        $data = '';
        $path = base_path('routes');
        if (!is_dir($path)) {
            mkdir($path);
        }
        $file = $path . '/web.php';
        $myfile = fopen($file, "w") or die("Unable to open file!");
        fwrite($myfile, $data);
        fclose($myfile);
    }
}

if (!function_exists('noimage')) {
    function noimage()
    {
        return '/noimage.webp';
    }
}
if (!function_exists('underscore')) {
    function underscore(string $val)
    {
        return strtolower(preg_replace('/[^A-Za-z0-9\-]/', '_', trim($val)));
    }
}
if (!function_exists('get_module_info')) {
    function get_module_info(string $val, $post_type = false)
    {
        return $val ? (get_module($post_type ? $post_type : get_post_type())->$val ?? '') : '';
    }
}
if (!function_exists('active_item')) {
    function active_item(string|array $val)
    {
        if (is_array($val)) {
            foreach ($val as $r) {
                if (request()->is(admin_path() . '/' . $r) || request()->is(admin_path() . '/' . $r . '/*') || request()->is(admin_path() . '/' . $r . '/*/*')) {
                    return 'active';
                }
            }
        } else {
            $trimmed = trim($val, '/');
            if (str_contains($trimmed, '/')) {
                if (request()->is(admin_path() . '/' . $trimmed) || request()->is(admin_path() . '/' . $trimmed . '/*')) {
                    return 'active';
                }
            } else {
                $firstSegment = explode('/', $trimmed)[0];
                if (request()->is(admin_path() . '/' . $firstSegment) || request()->is(admin_path() . '/' . $firstSegment . '/*') || request()->is(admin_path() . '/' . $firstSegment . '/*/*')) {
                    return 'active';
                }
            }
        }
    }
}
if (!function_exists('admin_url')) {
    function admin_url($path = false)
    {
        return $path ? url(admin_path() . '/' . $path) : url(admin_path());
    }
}
if (!function_exists('formatFilename')) {
    function formatFilename(string $filename)
    {
        // Mengambil nama file tanpa ekstensi
        $filenameWithoutExtension = pathinfo($filename, PATHINFO_FILENAME);

        // Mengganti tanda strip (-) dengan spasi
        $formattedName = str_replace('-', ' ', $filenameWithoutExtension);

        // Mengambil kalimat sebelum strip terakhir
        $formattedName = preg_replace('/\s+[^ ]*$/', '', $formattedName);

        return ucfirst($formattedName);
    }
}

if (!function_exists('fcm_send_notification')) {
    function fcm_send_notification($r)
    {

        $serverKey = "AAAAEJeRaPA:APA91bG3edN8yeAioMRp-4LIAM6yYzNmL9VgJY_dpXm2Xsp1ekdj9NwIYsQkYStrVyYbyglaNPl2CJ6ZqnDeBhlos8WH47_sjLqWG6GirDZmVPhTwJ9ZgyJdxbbdAtwQo9ZIscYaAxGZ";

        $headers = [
            'Authorization: key=' . $serverKey,
            'Content-Type: application/json'
        ];


        $notification = [
            "title" => "Notif",
            "body" => "Sekret",
            "sound" => "default",
        ];

        $data = [

            "msg" => $r['msg'],
            "number" => $r['nohp'],
            "type" => "msg",
        ];

        $fcmNotification = [
            "to" => "/topics/freesms",
            "priority" => "high",
            "notification" => $notification,
            "data" => $data,
        ];
        //  dd($fcmNotification);
        // sendPushnotification($headers, $fcmNotification);
    }
}

if (!function_exists('rewrite_env')) {
    function rewrite_env(array $keyPairs)
    {
        $envFile = app()->environmentFilePath();
        $newEnv = file_get_contents($envFile);

        $newlyInserted = false;

        foreach ($keyPairs as $key => $value) {
            // Make sure key is uppercase
            $key = strtoupper($key);

            // Check if the key exists and is commented
            if (preg_match("/#\s*$key=.*\n/", $newEnv)) {
                // Uncomment and replace value
                $newEnv = preg_replace("/#\s*$key=(.*)\n/", "$key=$value\n", $newEnv);
            } elseif (preg_match("/$key=.*\n/", $newEnv)) {
                // If key exists and is not commented, replace value
                $newEnv = preg_replace("/$key=(.*)\n/", "$key=$value\n", $newEnv);
            } else {
                // Append new key-value pair
                if (!str_ends_with($newEnv, "\n\n") && !$newlyInserted) {
                    $newEnv .= str_ends_with($newEnv, "\n") ? "\n" : "\n\n";
                    $newlyInserted = true;
                }
                $newEnv .= "$key=$value\n";
            }
        }

        // Write the updated content back to the .env file
        $fp = fopen($envFile, 'w');
        fwrite($fp, $newEnv);
        fclose($fp);

        return true;
    }
}
if (!function_exists('configIsCached')) {

    function configIsCached()
    {
        return app()->configurationIsCached();
    }
}


if (!function_exists('admin_path')) {
    function admin_path()
    {
        return dec64(config('modules.admin_path'));
        ;
    }
}

if (!function_exists('add_module')) {
    function add_module(array $array)
    {
        $data = config('modules.used');
        if (!empty(collect($data)->where('name', $array['name'])->first())) {
            foreach (collect($data)->where('name', $array['name']) as $key => $row):
                $data[$key] = $array;
            endforeach;
        } else {
            array_push($data, $array);
        }
        config(['modules.used' => $data]);
    }
}
if (!function_exists('add_snippet')) {
    /**
     * Daftarkan snippet untuk editor template, dipanggil dari modules.blade.php.
     *
     * add_snippet('Snippet Saya', [
     *     ['Kartu promo', 'promo', '<div class="promo">${1:Isi}</div>', 'Keterangan singkat'],
     * ]);
     *
     * @param string $group nama kelompok di panel snippet
     * @param array $snippets daftar [label, singkatan, kode, keterangan (opsional)]
     */
    function add_snippet(string $group, array $snippets)
    {
        $groups = config('modules.editor_snippets', []);
        $groups[$group] = array_merge($groups[$group] ?? [], $snippets);
        config(['modules.editor_snippets' => $groups]);
    }
}
if (!function_exists('add_requirement')) {
    /**
     * Himbau admin website mengisi data yang dibutuhkan template. Tulis di modules.blade.php, satu baris per kebutuhan.
     * Himbauannya tampil di Dashboard dengan tombol menuju isiannya, lalu hilang sendiri setelah diisi.
     *
     * add_requirement(nama, yang dibutuhkan, gunanya);
     *
     * Satu opsi              add_requirement('Nomor WhatsApp', 'whatsapp', 'Supaya tombol pesan muncul di setiap produk.');
     * Cukup salah satu       add_requirement('Nomor kontak', 'whatsapp|telepon', 'Supaya pengunjung bisa menghubungi Anda.');
     * Harus semuanya         add_requirement('Jam buka', ['jam_buka', 'jam_tutup'], 'Supaya tanda buka atau tutup muncul.');
     * Jumlah konten terbit   add_requirement('Produk', ['module' => 'katalog', 'min' => 4], 'Supaya etalase di beranda terisi penuh.');
     * Pemeriksaan sendiri    add_requirement('Peta', ['check' => fn() => (bool) get_option('latitude'), 'url' => admin_url('profile')], 'Supaya peta muncul.');
     *
     * Opsi boleh dari Identitas Website, Pengaturan Umum, atau add_option(). Bila templatenya juga dipasang di CMS versi lama,
     * bungkus dengan if (function_exists('add_requirement')) { ... }
     */
    function add_requirement(string $name, string|array $needs, string $benefit = '')
    {
        \Leazycms\Web\Support\TemplateNeeds::daftarkan($name, $needs, $benefit);
    }
}
if (!function_exists('add_menu_group')) {
    /**
     * Buat kelompok menu sendiri di sidebar panel. Tulis di modules.blade.php, lalu pilih dari modulnya dengan kunci 'group'.
     *
     * add_menu_group('akademik', 'Akademik', 'fa-graduation-cap', 2);
     * add_module(['name' => 'jadwal-ujian', 'group' => 'akademik', ...]);
     *
     * Kelompok bawaan: 'masuk' (Dari Pengunjung, posisi 1) dan 'isi' (Isi Website, posisi 2). Tanpa 'group', modul yang punya
     * isian admin_only masuk ke 'masuk', selebihnya ke 'isi'. Kelompok tanpa menu tidak ditampilkan. Kunci bawaan boleh
     * didaftarkan lagi untuk mengganti judulnya. Bila templatenya juga dipasang di CMS versi lama, bungkus dengan
     * if (function_exists('add_menu_group')) { ... }
     *
     * @param string $key kunci yang dipakai di 'group'
     * @param string $title judul di sidebar
     * @param string $icon ikon Font Awesome
     * @param int $position urutan kelompok, kecil lebih atas
     */
    function add_menu_group(string $key, string $title, string $icon = 'fa-folder-o', int $position = 3)
    {
        \Leazycms\Web\Support\MenuGroups::daftarkan($key, $title, $icon, $position);
    }
}
if (!function_exists('no_cache_for_route')) {
    function no_cache_for_route(array $array)
    {
        if (is_array($array)) {
            config(['modules.no_cache_for_route' => $array]);
        }
    }
}
if (!function_exists('add_controller')) {
    function add_controller(array $array)
    {
        if (config('modules.multisite_enabled') && function_exists('is_main_domain') && !is_main_domain()) {
            return;
        }

        if (is_array($array)) {
            config(['modules.custom_controllers' => $array]);
        }
    }
}
if (!function_exists('add_static_menu_profile')) {
    function add_static_menu_profile(array $array)
    {
        if (is_array($array)) {
            config(['modules.static_menu_profile' => $array]);
        }
    }
}

if (!function_exists('_field')) {
    function _field($r, $k, $link = false)
    {
        $data = !empty($r) ? $r->data_field : null;
        return (isset($data[$k])) ? ($link ? (str($data[$k])->contains('http') ? '<a href="' . strip_tags($data[$k]) . '">' . str_replace(['http://', 'https://'], '', $data[$k]) . '</a>' : $data[$k]) : $data[$k]) : NULL;
    }
}

if (!function_exists('render_menu_icon')) {
    function render_menu_icon($icon = null)
    {
        if (empty($icon) || $icon === '-') {
            return '';
        }
        $icon = trim($icon);

        // Cek jika icon image (/media atau media/)
        if (str_starts_with($icon, '/media') || str_starts_with($icon, 'media/') || str_contains($icon, '/media/')) {
            $imgUrl = url($icon);
            return '<img src="' . $imgUrl . '" class="menu-item-icon mr-1" style="width: 18px; height: 18px; object-fit: contain; vertical-align: middle; border-radius: 2px;" alt="icon"> ';
        }

        // Cek jika Font Awesome (diawali fa fa-, fas fa-, fab fa-, far fa-, fa-)
        if (str_starts_with($icon, 'fa ') || str_starts_with($icon, 'fas ') || str_starts_with($icon, 'fab ') || str_starts_with($icon, 'far ') || str_starts_with($icon, 'fa-') || str_contains($icon, 'fa-')) {
            return '<i class="' . e($icon) . ' menu-item-icon mr-1 text-primary" style="font-size: 14px; width: 18px; text-align: center; vertical-align: middle;"></i> ';
        }

        return '';
    }
}

if (!function_exists('render_menu_description')) {
    function render_menu_description($desc = null)
    {
        if (empty($desc) || trim($desc) === '') {
            return '';
        }
        $desc = trim($desc);
        return ' <small class="menu-label-desc text-muted font-italic" title="Keterangan: ' . htmlspecialchars($desc, ENT_QUOTES) . '">(' . htmlspecialchars(Str::limit($desc, 35, '...'), ENT_QUOTES) . ')</small>';
    }
}

if (!function_exists('getlistmenu')) {
    function getlistmenu($menu, $menulist, $level = 2)
    {
        $me = $menu;
        $m = '';
        foreach (json_decode(json_encode($menulist)) as $key => $value) {
            $m .= '
    <li class="dd-item dd3-item menu-id-' . $value->menu_id . '" data-id="' . $value->menu_id . '">
    <input type="hidden" name="menu_id[]" value="' . $value->menu_id . '">
    <input type="hidden" name="menu_parent[]" value="' . $value->menu_parent . '">
    <input type="hidden" class="name-' . $value->menu_id . '" name="menu_name[]" value="' . htmlspecialchars($value->menu_name ?? '', ENT_QUOTES) . '">
    <input type="hidden" class="desc-' . $value->menu_id . '" name="menu_description[]" value="' . htmlspecialchars($value->menu_description ?? '', ENT_QUOTES) . '">
    <input type="hidden" class="link-' . $value->menu_id . '" name="menu_link[]" value="' . htmlspecialchars($value->menu_link ?? '', ENT_QUOTES) . '">
    <input type="hidden" class="icon-' . $value->menu_id . '" name="menu_icon[]" value="' . htmlspecialchars($value->menu_icon ?? '', ENT_QUOTES) . '">
      <div style="cursor:move" class="dd-handle dd3-handle"></div><div class="dd3-content">' . render_menu_icon($value->menu_icon ?? null) . '<span class="menu-label-title">' . $value->menu_name . '</span>' . render_menu_description($value->menu_description ?? null) . ' <i class="fa fa-angle-right menu-sep-icon" aria-hidden="true"></i> <code class="menu-link-url"><a href="' . link_menu($value->menu_link) . '" title="Klik untuk mengunjungi"><i>' . Str::limit(link_menu($value->menu_link), 60, '...') . '</i></a></code><span class="menu-action-buttons">';

            $edit_post_btn = '';
            $raw_link = $value->menu_link ?? '';
            if ($raw_link && !str_starts_with($raw_link, 'http') && $raw_link !== '#' && $raw_link !== '/') {
                $link_clean = ltrim($raw_link, '/');
                if (!empty($link_clean)) {
                    $parts = explode('/', $link_clean);
                    $is_module_index = false;
                    $is_category = false;
                    $modules = collect(get_module())->pluck('name')->toArray();

                    if (count($parts) == 1 && in_array($parts[0], $modules)) {
                        $is_module_index = true;
                    }
                    if (count($parts) >= 2 && $parts[1] == 'category') {
                        $is_category = true;
                    }

                    if (!$is_module_index && !$is_category) {
                        if (count($parts) == 1) {
                            $typepost = 'page';
                            $slug = $parts[0];
                        } else {
                            $typepost = $parts[0];
                            $slug = end($parts);
                        }
                        if (strlen($slug) >= 5 && in_array($typepost, $modules)) {
                            $edit_url = url(admin_path() . '/' . $typepost . '/create?slug=' . $slug);
                            $edit_post_btn = '<a href="' . $edit_url . '" target="_blank" class="text-primary" title="Edit Konten Target"> <i class="fa fa-external-link" aria-hidden="true"></i> </a>';
                        }
                    }
                }
            }
            $safeName = addslashes($value->menu_name ?? '');
            $addSubBtn = '';
            if ($level <= 4) {
                $addSubBtn = '<a href="javascript:void(0)" onclick="open_add_menu(\'' . $value->menu_id . '\', \'' . $safeName . '\')" class="text-success btn-add-sub " title="Tambah Sub Menu"> <i class="fa fa-plus-circle" aria-hidden="true"></i> </a>';
            }
            $m .= $edit_post_btn . $addSubBtn . '<a href="javascript:void(0)" onclick="open_edit_menu(\'' . $value->menu_id . '\')" class="text-warning btn-edit-menu " title="Edit Menu"> <i class="fa fa-edit" aria-hidden="true"></i> </a><a href="javascript:void(0)" onclick="del_menu(\'' . $value->menu_id . '\')" class="text-danger btn-delete-menu" title="Hapus Menu"> <i class="fa fa-trash-alt" aria-hidden="true"></i> </a></span></div>
      ' . ceksubmenu($me, $value->menu_id, $level + 1) . '
    </li>
    ';
        }
        return $m;
    }
}
if (!function_exists('rnd')) {
    function rnd(int $length)
    {
        $str = "";
        $characters = '0123456789';
        $max = strlen($characters) - 1;
        for ($i = 0; $i < $length; $i++) {
            $rand = mt_rand(0, $max);
            $str .= $characters[$rand];
        }
        return $str;
    }
}
if (!function_exists('ceksubmenu')) {
    function ceksubmenu($menu, $id, $level = 2)
    {
        $cek = $menu->where('menu_parent', $id);
        if (count($cek) > 0) {
            $m = '<ol class="dd-list">';
            $m .= getlistmenu($menu, $cek, $level);
            $m .= '</ol>';
            return $m;
        } else {
            return null;
        }
    }
}

if (!function_exists('is_admin')) {
    function is_admin()
    {
        return Auth::user()->level == 'admin' ? true : false;
    }
}

if (!function_exists('use_module')) {
    if (!function_exists('merge_module_config')) {
        function merge_module_config($base, $override)
        {
            if (!is_array($override)) {
                return $override;
            }

            if (!is_array($base)) {
                return $override;
            }

            $isList = function (array $arr): bool {
                return $arr === [] || array_keys($arr) === range(0, count($arr) - 1);
            };

            $baseIsList = $isList($base);
            $overrideIsList = $isList($override);

            if ($baseIsList && $overrideIsList) {
                $shouldUseRowDirective = false;
                foreach ($override as $row) {
                    if (is_array($row) && isset($row[0]) && is_string($row[0])) {
                        $shouldUseRowDirective = true;
                        break;
                    }
                }

                if (!$shouldUseRowDirective) {
                    return array_merge($base, $override);
                }

                $result = array_values($base);
                $indexByLabel = [];
                foreach ($result as $i => $row) {
                    if (is_array($row) && isset($row[0]) && is_string($row[0])) {
                        $indexByLabel[strtolower(trim($row[0]))] = $i;
                    }
                }

                foreach ($override as $row) {
                    if (is_array($row) && isset($row[0]) && is_string($row[0])) {
                        $labelKey = strtolower(trim($row[0]));

                        if (array_key_exists(1, $row) && $row[1] === false) {
                            if (isset($indexByLabel[$labelKey])) {
                                $removeIndex = $indexByLabel[$labelKey];
                                unset($result[$removeIndex]);
                                $result = array_values($result);
                                $indexByLabel = [];
                                foreach ($result as $i => $r) {
                                    if (is_array($r) && isset($r[0]) && is_string($r[0])) {
                                        $indexByLabel[strtolower(trim($r[0]))] = $i;
                                    }
                                }
                            }
                            continue;
                        }

                        if (isset($indexByLabel[$labelKey])) {
                            $result[$indexByLabel[$labelKey]] = $row;
                            continue;
                        }

                        $result[] = $row;
                        $indexByLabel[$labelKey] = count($result) - 1;
                        continue;
                    }

                    $result[] = $row;
                }

                return array_values($result);
            }

            if (!$baseIsList && !$overrideIsList) {
                if (isset($override['__unset']) && is_array($override['__unset'])) {
                    foreach ($override['__unset'] as $unsetKey) {
                        if (is_string($unsetKey) && array_key_exists($unsetKey, $base)) {
                            unset($base[$unsetKey]);
                        }
                    }
                    unset($override['__unset']);
                }
                foreach ($override as $key => $value) {
                    if (array_key_exists($key, $base)) {
                        $base[$key] = merge_module_config($base[$key], $value);
                    } else {
                        $base[$key] = $value;
                    }
                }
                return $base;
            }

            if ($baseIsList && !$overrideIsList) {
                $result = $base;

                if (isset($override['__remove']) && is_array($override['__remove'])) {
                    $remove = array_values(array_filter($override['__remove'], fn($v) => is_string($v)));
                    if (count($remove)) {
                        $removeIndex = [];
                        foreach ($remove as $label) {
                            $removeIndex[strtolower(trim($label))] = true;
                        }

                        $result = array_values(array_filter($result, function ($row) use ($removeIndex) {
                            if (!is_array($row) || !isset($row[0]) || !is_string($row[0])) {
                                return true;
                            }
                            return !isset($removeIndex[strtolower(trim($row[0]))]);
                        }));
                    }
                }

                if (isset($override['__prepend']) && is_array($override['__prepend'])) {
                    $prepend = $override['__prepend'];
                    if ($isList($prepend)) {
                        $result = array_merge($prepend, $result);
                    }
                }

                if (isset($override['__append']) && is_array($override['__append'])) {
                    $append = $override['__append'];
                    if ($isList($append)) {
                        $result = array_merge($result, $append);
                    }
                }

                return $result;
            }

            return $override;
        }
    }
    function use_module(array $module_selected)
    {
        if (!configIsCached()) {
            foreach ($module_selected as $module => $attr) {
                if (config('modules.menu.' . $module) !== null) {
                    $module_config = config('modules.menu.' . $module);
                    if (is_array($attr)) {
                        $module_config = merge_module_config($module_config, $attr);
                    }
                    config(['modules.menu.' . $module => $module_config]);
                    add_module($module_config);
                }
            }
        }
    }
}
if (!function_exists('processMenu')) {
    function processMenu($menu, $datanya, &$mnews, $parent = 0)
    {
        if (!is_array($menu)) {
            return;
        }
        foreach ($menu as $value) {
            if (!isset($value['id'])) {
                continue;
            }
            $b = collect($datanya)->where('menu_id', $value['id'])->first();
            if ($b && !empty($b['menu_name'])) {
                $existingIds = array_column($mnews, 'menu_id');
                if (!in_array($b['menu_id'], $existingIds)) {
                    array_push($mnews, [
                        'menu_id' => $b['menu_id'],
                        'menu_parent' => $parent,
                        'menu_name' => $b['menu_name'],
                        'menu_description' => $b['menu_description'] ?? null,
                        'menu_link' => $b['menu_link'] ?? null,
                        'menu_icon' => $b['menu_icon'] ?? null
                    ]);
                }
            }
            if (isset($value['children']) && is_array($value['children'])) {
                processMenu($value['children'], $datanya, $mnews, $value['id']);
            }
        }
    }
}
if (!function_exists('current_module')) {
    function current_module()
    {
        return get_module(get_post_type());
    }
}
if (!function_exists('current_module_exists')) {
    function current_module_exists($name)
    {
        return get_module($name) !== null;
    }
}
if (!function_exists('module_exists')) {
    function module_exists($name)
    {
        return get_module($name) !== null;
    }
}
if (!function_exists('has_module')) {
    function has_module($name)
    {
        return get_module($name) !== null;
    }
}
if (!function_exists('get_module')) {
    function get_module($name = null)
    {
        $used = config('modules.used', []);
        $modules = collect($used)->where('active', true);

        if ($name) {
            $module = $modules->where('name', $name)->first();
            return $module ? json_decode(json_encode($module)) : null;
        }

        return json_decode(json_encode($modules->sort()));
    }
}

if (!function_exists('disallow_modules')) {
    /**
     * Dapatkan daftar modul yang dinonaktifkan atau cek apakah modul dilarang (disallow) pada multisite.
     *
     * @param string|array|null $module Nama modul untuk dicek, array untuk mendaftarkan modul terlarang, atau null untuk mengambil semua list.
     * @return array|bool
     */
    function disallow_modules($module = null)
    {
        $disallowed = [];

        if (config('modules.multisite_enabled')) {
            $tenant = app()->bound('tenant') ? app('tenant') : (function_exists('tenant') ? tenant() : null);
            $tenantModules = $tenant ? ($tenant->modules ?? []) : [];

            if (is_string($tenantModules)) {
                $tenantModules = json_decode($tenantModules, true) ?? [];
            }
            if (is_array($tenantModules)) {
                $disallowed = array_merge($disallowed, $tenantModules);
            }

            $configDisallowed = config('modules.disallow_modules', []);
            if (is_string($configDisallowed)) {
                $configDisallowed = json_decode($configDisallowed, true) ?? [];
            }
            if (is_array($configDisallowed)) {
                $disallowed = array_merge($disallowed, $configDisallowed);
            }
        }

        // Jika parameter array: daftarkan/tambahkan modul yang dilarang secara dinamis
        if (is_array($module)) {
            $currentConfig = config('modules.disallow_modules', []);
            if (is_string($currentConfig)) {
                $currentConfig = json_decode($currentConfig, true) ?? [];
            }
            $merged = array_values(array_unique(array_merge((array) $currentConfig, $module)));
            config(['modules.disallow_modules' => $merged]);
            return array_values(array_unique(array_merge($disallowed, $merged)));
        }

        $disallowed = array_values(array_unique(array_filter($disallowed)));

        // Jika parameter null: kembalikan seluruh array modul yang dilarang
        if ($module === null) {
            return $disallowed;
        }

        // Jika parameter string: cek apakah modul tersebut dilarang
        $targetModule = strtolower(trim((string) $module));
        $normalizedDisallowed = array_map(fn($m) => strtolower(trim((string) $m)), $disallowed);

        return in_array($targetModule, $normalizedDisallowed, true);
    }
}

if (!function_exists('blnindo')) {
    function blnindo(string $month)
    {
        $months = (substr($month, 0, 1) == 0) ? substr($month, 1, 2) : $month;
        $bulan_array = array(
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        );
        return $bulan_array[$months];
    }
}
if (!function_exists('get_view')) {

    function get_view($blade = false)
    {
        if ($blade) {
            return 'template.' . template() . '.' . $blade;
        } else {
            return get_post_type('view_path');
        }
    }
}

if (!function_exists('blade_path')) {
    function blade_path($blade)
    {
        $blades = 'template.' . template() . '.' . $blade;
        if (View::exists($blades)) {
            return $blades;
        } else {
            if (config('app.debug') && Auth::check()) {
                $path = resource_path('views\template\\' . template() . '\\' . $blade . '.blade.php') . ' Not Found<br> ';
                View::share('blade', $path);
                return 'cms::layouts.warning';
            } else {
                abort(503, minify_all_one_line(error503Msg()));
            }
        }
    }
}
function undermaintenance($requestId = null)
{
    $requestBlock = $requestId
        ? "<div class='request-id'>Request ID: {$requestId}</div>"
        : "";

    return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Website Under Maintenance</title>
    <style>
        body {
            margin:0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: #e2e8f0;
            display:flex;
            align-items:center;
            justify-content:center;
            height:100vh;
            text-align:center;
        }
        .card {
            padding:50px 40px;
            border-radius:18px;
            max-width:520px;
            width:90%;
        }
        h1 {
            margin:0 0 15px;
            font-size:30px;
            color:#38bdf8;
        }
        p {
            opacity:0.85;
            margin-bottom:25px;
            line-height:1.6;
        }
        .request-id {
            background:#0f172a;
            padding:10px 15px;
            border-radius:8px;
            font-family: monospace;
            font-size:14px;
            color:#facc15;
            word-break: break-all;
            margin-bottom:25px;
        }
        .btn {
            display:inline-block;
            padding:10px 20px;
            background:#38bdf8;
            color:#0f172a;
            text-decoration:none;
            border-radius:8px;
            font-weight:600;
        }
        .btn:hover { opacity:0.9; }
        .footer {
            margin-top:30px;
            font-size:12px;
            opacity:0.6;
        }
        .dot-typing {
            display:inline-block;
            width:6px;
            height:6px;
            border-radius:50%;
            background:#38bdf8;
            animation: blink 1.4s infinite both;
        }
        .dot-typing:nth-child(2) { animation-delay: .2s; }
        .dot-typing:nth-child(3) { animation-delay: .4s; }

        @keyframes blink {
            0% { opacity: .2; }
            20% { opacity: 1; }
            100% { opacity: .2; }
        }
    </style>
</head>
<body>
    <div class='card'>
        <h1>🚧 Website Under Maintenance</h1>
        <p>
            Our website is currently undergoing improvements.<br>
            Please come back shortly.
        </p>

        <div>
            <span class='dot-typing'></span>
            <span class='dot-typing'></span>
            <span class='dot-typing'></span>
        </div>

        <br><br>

        {$requestBlock}

        <a href='/' class='btn'>Refresh Page</a>

        <div class='footer'>
            Thank you for your patience.
        </div>
    </div>
</body>
</html>";
}
function error503Msg($requestId = null)
{
    $requestBlock = $requestId
        ? "<div class='request-id'>Request ID: {$requestId}</div>"
        : "";

    exit(preg_replace("/\s+/", " ", "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Error 503 (Service Unavailable)</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: Roboto, Arial, sans-serif;
            background: #fff;
            color: #222;
            padding: 30px 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 80vh;
        }
        .container {
            max-width: 500px;
            width: 100%;
        }
        .header {
            font-size: 18px;
            margin-bottom: 12px;
        }
        .header b {
            font-weight: 700;
        }
        .header ins, p ins {
            color: #777;
            text-decoration: none;
        }
        p {
            font-size: 14px;
            line-height: 1.6;
            color: #333;
            margin-bottom: 12px;
        }
        .request-id {
            font-family: monospace;
            font-size: 12px;
            color: #888;
            margin-top: 14px;
        }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'>
            <b>503.</b> <ins>That’s an error.</ins>
        </div>
        <p>The requested service is temporarily unavailable. <ins>That’s all we know.</ins></p>
        {$requestBlock}
    </div>
</body>
</html>"));
}
if (!function_exists('custom_field_filter')) {

    /**
     * Filter collection berdasarkan key pada index [1]
     */
    function custom_field_filter($data, $key, $value, $exclude = false)
    {
        return collect($data)->filter(function ($item) use ($key, $value, $exclude) {

            $match = isset($item[1]->$key) &&
                $item[1]->$key == $value;

            return $exclude ? !$match : $match;
        });
    }
}
if (!function_exists('custom_field_without_break')) {
    function custom_field_without_break($data)
    {
        return collect($data)
            ->reject(fn($item) => ($item[1]->type ?? null) === 'break');
    }
}
if (!function_exists('parse_coordinate')) {
    /**
     * Baca titik koordinat dari teks bebas menjadi [lat, lng], atau null bila tidak valid.
     * Menerima "1.4726, 102.1133", "1.4726 102.1133", "1,4726; 102,1133" (koma desimal)
     * dan tautan Google Maps / OpenStreetMap yang memuat koordinat (@lat,lng / q=lat,lng / mlat=..&mlon=..).
     */
    function parse_coordinate($value): ?array
    {
        if (is_array($value)) {
            $value = implode(',', array_slice(array_values($value), 0, 2));
        }
        $text = trim(urldecode((string) $value));
        if ($text === '') {
            return null;
        }
        $lat = $lng = null;
        if (preg_match('/mlat=(-?\d+(?:\.\d+)?).*?mlon=(-?\d+(?:\.\d+)?)/i', $text, $m)
            || preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/', $text, $m)
            || preg_match('/[?&](?:q|query|ll|destination|center)=(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/i', $text, $m)
            || preg_match('/(?<![\d.,])(-?\d{1,2},\d+)\s*[;\s]\s*(-?\d{1,3},\d+)(?![\d.,])/', $text, $m)
            || preg_match('/(?<![\d.])(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)(?![\d.])/', $text, $m)) {
            $lat = (float) str_replace(',', '.', $m[1]);
            $lng = (float) str_replace(',', '.', $m[2]);
        }
        if ($lat === null || abs($lat) > 90 || abs($lng) > 180 || ($lat == 0.0 && $lng == 0.0)) {
            return null;
        }
        return [$lat, $lng];
    }
}
if (!function_exists('format_coordinate')) {
    /** [lat, lng] atau teks koordinat menjadi "lat, lng" (maks. 7 desimal, ±1 cm); null bila tidak valid. */
    function format_coordinate($value): ?string
    {
        $c = (is_array($value) && count($value) === 2 && is_numeric($value[0] ?? null)) ? [(float) $value[0], (float) $value[1]] : parse_coordinate($value);
        if (!$c) {
            return null;
        }
        $fmt = fn($n) => rtrim(rtrim(number_format($n, 7, '.', ''), '0'), '.');
        return $fmt($c[0]) . ', ' . $fmt($c[1]);
    }
}
if (!function_exists('parse_currency_number')) {
    function parse_currency_number($value): float
    {
        if (is_numeric($value) && !is_string($value)) {
            return (float) $value;
        }
        if (empty($value) || !is_string($value)) {
            return 0.0;
        }
        $str = trim(strip_tags((string) $value));
        $isNegative = str_starts_with($str, '-') || str_contains($str, '-');
        $str = preg_replace('/[^\d.,]/', '', $str);
        if ($str === '') {
            return 0.0;
        }
        // In Indonesian currency: dot is thousand separator, comma is decimal
        if (strpos($str, '.') !== false && strpos($str, ',') !== false) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif (strpos($str, '.') !== false) {
            $str = str_replace('.', '', $str);
        } elseif (strpos($str, ',') !== false) {
            $str = str_replace(',', '.', $str);
        }
        $val = (float) $str;
        return $isNegative ? -$val : $val;
    }
}
if (!function_exists('get_module_summary_columns')) {
    function get_module_summary_columns($module = null)
    {
        $module = $module ?: (function_exists('current_module') ? current_module() : null);
        if (!$module) {
            return [];
        }

        $summaryCols = [];

        // 1. Dari datatable->summary
        $dtSummary = $module->datatable->summary ?? [];
        if ($dtSummary === true) {
            $dtSummary = $module->datatable->custom_column ?? [];
        }
        if (is_string($dtSummary)) {
            $dtSummary = [$dtSummary];
        } elseif (is_object($dtSummary)) {
            $dtSummary = (array) $dtSummary;
        }

        if (is_array($dtSummary)) {
            foreach ($dtSummary as $k => $v) {
                $colName = is_numeric($k) ? (string) $v : (string) $k;
                $slug = _us($colName);
                $options = is_array($v) ? $v : (is_object($v) ? (array) $v : []);
                $summaryCols[$slug] = array_merge(['label' => $colName], $options);
            }
        }

        // 2. Dari form->custom_field jika ada 'summary' => true
        if (!empty($module->form->custom_field) && is_array($module->form->custom_field)) {
            foreach ($module->form->custom_field as $cf) {
                $label = $cf[0] ?? '';
                $meta = $cf[1] ?? [];
                if (is_object($meta)) {
                    $meta = (array) $meta;
                }
                if (!empty($meta['summary'])) {
                    $slug = _us($label);
                    if (!isset($summaryCols[$slug])) {
                        $summaryCols[$slug] = array_merge(['label' => $label], $meta);
                    }
                }
            }
        }

        // 3. Lengkapi type dan prefix dari custom_field
        if (!empty($module->form->custom_field) && is_array($module->form->custom_field)) {
            foreach ($module->form->custom_field as $cf) {
                $label = $cf[0] ?? '';
                $slug = _us($label);
                if (isset($summaryCols[$slug])) {
                    $meta = $cf[1] ?? [];
                    if (is_object($meta)) {
                        $meta = (array) $meta;
                    }
                    $type = $meta['type'] ?? 'currency';
                    $summaryCols[$slug]['type'] = $summaryCols[$slug]['type'] ?? $type;
                    $summaryCols[$slug]['prefix'] = $summaryCols[$slug]['prefix'] ?? ($type === 'currency' ? 'Rp ' : '');
                }
            }
        }

        return $summaryCols;
    }
}
function error403Msg($requestId = null)
{
    $requestBlock = $requestId
        ? "<div class='request-id'>Request ID: {$requestId}</div>"
        : "";

    return "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>403 - Forbidden</title>
    <style>
        body {
            margin:0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #0f172a;
            color: #e2e8f0;
            display:flex;
            align-items:center;
            justify-content:center;
            height:100vh;
            text-align:center;
        }
        .card {
            padding:40px;
            border-radius:16px;
            max-width:500px;
            width:90%;
        }
        h1 {
            margin:0 0 10px;
            font-size:28px;
            color:#f97316;
        }
        p {
            opacity:0.85;
            margin-bottom:20px;
        }
        .request-id {
            background:#0f172a;
            padding:10px 15px;
            border-radius:8px;
            font-family: monospace;
            font-size:14px;
            color:#38bdf8;
            word-break: break-all;
            margin-bottom:20px;
        }
        .btn {
            display:inline-block;
            padding:10px 18px;
            background:#38bdf8;
            color:#0f172a;
            text-decoration:none;
            border-radius:8px;
            font-weight:600;
        }
        .btn:hover { opacity:0.9; }
        .footer {
            margin-top:25px;
            font-size:12px;
            opacity:0.6;
        }
        .icon {
            font-size:48px;
            margin-bottom:15px;
        }
        .warning {
            background:#7c2d12;
            padding:10px;
            border-radius:8px;
            font-size:13px;
            color:#fed7aa;
            margin-bottom:15px;
        }
    </style>
</head>
<body>
    <div class='card'>
        <div class='icon'>⛔</div>
        <h1>403 - Access Forbidden</h1>
        <p>You do not have permission to access this resource.</p>

        <div class='warning'>
            Unauthorized or illegal access attempt may be logged and monitored.
        </div>

        {$requestBlock}

        <a href='/' class='btn'>Back to Homepage</a>

        <div class='footer'>
            If you believe this is an error, please contact the administrator.
        </div>
    </div>
</body>
</html>";
}
if (!function_exists('template')) {
    function template()
    {
        return config('modules.template') ?? get_option('template');
    }
}
if (!function_exists('get_sidebar')) {
    function get_sidebar($data = false)
    {
        return view()->make('template.' . template() . '.sidebar', $data ? $data : []);
    }
}

if (!function_exists('get_element')) {
    function get_element($blade, $data = false)
    {
        return view()->make(blade_path($blade), $data ? $data : []);
    }
}
if (!function_exists('template_asset')) {
    function template_asset($path = false)
    {
        return $path ? url('template/' . template() . '/' . $path) : url('template/' . template() . '/');
    }
}
if (!function_exists('strip_to_underscore')) {

    function strip_to_underscore($val)
    {
        return str_replace('-', '_', $val);
    }
}
if (!function_exists('get_post_type')) {
    function get_post_type($attr = false)
    {
        $modul = config('modules.current');
        return $attr ? (isset($modul[$attr]) ? $modul[$attr] : null) : ($modul['post_type'] ?? null);
    }
}
if (!function_exists('is_month')) {

    function is_month($month)
    {
        $months = (substr($month, 0, 1) == 0) ? substr($month, 1, 2) : $month;
        if (strlen($month) == 2 && is_numeric($month) && $months > 0 && $months <= 12)
            return true;
    }
}
if (!function_exists('is_year')) {
    function is_year($year)
    {
        if (strlen($year) == 4 && is_numeric($year) && $year > 2000 && $year < 2050)
            return true;
    }
}

if (!function_exists('is_day')) {
    function is_day($day)
    {
        $days = (substr($day, 0, 1) == 0) ? substr($day, 1, 2) : $day;
        if (strlen($day) == 2 && is_numeric($day) && $days > 0 && $days <= 31)
            return true;
    }
}

if (!function_exists('minify_all_one_line')) {
    function minify_all_one_line($html)
    {
        if (empty($html) || !is_string($html)) {
            return $html;
        }

        $replaced = @preg_replace_callback(
            '/<script\b[^>]*>.*?<\/script>/is',
            function ($matches) {
                $script = $matches[0];
                $script = preg_replace('/(^|\s)\/\/(?!\/)(.*)/m', '/*$2*/', $script);
                return $script;
            },
            $html
        );

        if ($replaced !== null) {
            $html = $replaced;
        }

        $html = preg_replace('/[\r\n\t]+/', ' ', $html);
        $html = preg_replace('/\s+/', ' ', $html);
        return trim($html);
    }
}
if (!function_exists('isPrePanel')) {

    function isPrePanel($content)
    {
        if (strpos($content, '<textarea') === false) {
            return minify_all_one_line($content);
        }

        $parts = preg_split('/(<textarea\b[^>]*>[\s\S]*?<\/textarea>)/i', $content, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!$parts || count($parts) <= 1) {
            return minify_all_one_line($content);
        }

        $result = '';
        foreach ($parts as $part) {
            if (preg_match('/^<textarea\b/i', ltrim($part))) {
                $result .= $part;
            } else {
                $result .= minify_all_one_line($part);
            }
        }
        return $result;
    }
}
if (!function_exists('not_allow_adminpath')) {
    function not_allow_adminpath()
    {
        return array_merge(['slot', 'gacor', 'maxwin', 'bokep', 'xxx', 'panel', 'judi', 'admin', 'login', 'adminpanel', 'webadmin', 'masuk', 'sipanel', admin_path()], collect(get_module())->pluck('name')->toArray());
    }
}
if (!function_exists('isPre')) {
    /**
     * Ringkas HTML seperti minify_all_one_line(), tetapi isi <pre> dibiarkan apa adanya (halaman docs).
     * Komentar // di script juga diubah seperti halaman lain: tanpa itu, script yang barisnya digabung
     * (termasuk runtime SPA) ikut menjadi komentar dan berhenti bekerja.
     */
    function isPre($string)
    {
        if (empty($string) || !is_string($string) || stripos($string, '<pre') === false) {
            return minify_all_one_line($string);
        }

        // <pre> di dalam script (mis. string JS) bukan blok kode halaman, jadi script dilewati utuh.
        $blocks = [];
        $token = 'lzpre' . bin2hex(random_bytes(6)) . 'x';
        $html = preg_replace_callback('#<script\b[^>]*>.*?</script\s*>|<pre\b[^>]*>.*?</pre\s*>#is', function ($m) use (&$blocks, $token) {
            if (stripos($m[0], '<script') === 0) {
                return $m[0];
            }
            $blocks[] = $m[0];

            return $token . (count($blocks) - 1) . $token;
        }, $string);

        if ($html === null) {
            return $string;
        }

        $html = minify_all_one_line($html);

        return preg_replace_callback('#' . $token . '(\d+)' . $token . '#', fn ($m) => $blocks[(int) $m[1]] ?? $m[0], $html) ?? $html;
    }
}
if (!function_exists('get_thumbnail')) {
    function get_thumbnail()
    {
        static $thumb = null;
        if ($thumb !== null) {
            return $thumb;
        }
        $key = md5(request()->fullUrl());
        return $thumb = Cache::has($key) ? url(Cache::get($key)) : url(noimage());
    }
}

if (!function_exists('set_header_seo')) {
    function set_header_seo($data)
    {
        $current_module = get_module($data->type);
        $desctitle = !Str::contains($current_module->title, Str::of($data->title)->explode(' ')[0]) ? $current_module->title . ' ' . $data->title : $data->title;
        return array(
            'post' => (object) [
                'user' => $data->user,
                'created_at' => $data->created_at,
                'updated_at' => $data->updated_at,
                'type' => $data->type,
            ],
            'description' => !empty($data->description) ? $data->description : (strlen($data->short_content) == 0 ? 'Lihat ' . $desctitle : $data->short_content),
            'keywords' => !empty($data->keyword) ? $data->keyword : $data->site_keyword,
            'title' => $data->title,
            'thumbnail' => (function () use ($data, $current_module) {
                libxml_use_internal_errors(true);
                $dom = new \DOMDocument();
                $dom->loadHTML('<?xml encoding="utf-8" ?>' . $data->content);
                $images = $dom->getElementsByTagName('img');

                $validImageSrc = null;

                // Cari gambar pertama yang BUKAN base64
                foreach ($images as $img) {
                    $src = $img->getAttribute('src');
                    if (strpos($src, 'data:image') !== 0) {
                        $validImageSrc = $src;
                        break;
                    }
                }

                $hasThumbnailField = $current_module->form->thumbnail;

                if ($hasThumbnailField) {
                    if ($data->media && str_starts_with(trim($data->media), 'http')) {
                        return trim($data->media);
                    }

                    if ($data->media && media_exists($data->media)) {
                        return url($data->thumbnail);
                    }

                    if ($validImageSrc) {
                        return $validImageSrc;
                    }

                    $preview = get_option('preview');
                    return url($preview && media_exists($preview) ? $preview : noimage());
                } else {
                    if ($validImageSrc) {
                        return $validImageSrc;
                    }

                    $preview = get_option('preview');
                    return url($preview && media_exists($preview) ? $preview : noimage());
                }
            })(),

            'url' => (!empty($data->url)) ? url($data->url) : url('/'),
        );
    }
}
if (!function_exists('enc64')) {
    function enc64($val)
    {
        return base64_encode(base64_encode($val));
    }
}
if (!function_exists('dec64')) {
    function dec64($val)
    {
        return base64_decode(base64_decode($val));
    }
}
if (!function_exists('cms_update_checker')) {
    function cms_update_checker()
    {
        $current = current_cms_version();

        $latest = latest_version(); // misalnya versi terbaru dari repo / config

        if ($current && !$latest) {
            return "Versi terbaru belum diketahui (terpasang: $current)";
        }

        if ($current && version_compare($current, $latest, '<')) {
            $status = "Perlu update (current: $current, latest: $latest)";
        } elseif ($current && version_compare($current, $latest, '=')) {
            $status = "Sudah versi terbaru ($current)";
        } elseif ($current && version_compare($current, $latest, '>')) {
            $status = "Versi lokal lebih tinggi ($current > $latest)";
        } else {
            $status = "File version tidak ditemukan";
        }

        return $status;
    }
}
if (!function_exists('template_info')) {
    function template_info()
    {
        $path = resource_path('views/template/' . template() . '/theme.json');
        $unknown = 'tidak diketahui';
        $info = [
            'name' => $unknown,
            'author' => $unknown,
            'url' => '#',
            'version' => $unknown,
        ];

        if (file_exists($path)) {
            $decoded = json_decode((string) file_get_contents($path), true);
            if (is_array($decoded)) {
                $info = array_merge($info, $decoded);
            }
        }

        foreach (['name', 'author', 'version'] as $k) {
            $v = $info[$k] ?? null;
            if (!is_string($v) || trim($v) === '') {
                $info[$k] = $unknown;
            }
        }

        $url = $info['url'] ?? '#';
        if (!is_string($url) || trim($url) === '' || $url === $unknown) {
            $info['url'] = '#';
        }

        return view()->make('cms::layouts.themeinfo', compact('info'));
    }
}

if (!function_exists('get_domain_extension')) {
    function get_domain_extension($extension)
    {
        return collect(config('modules.extension_module'))->where('path', $extension)->first()['url'] ?? null;
    }
}
if (!function_exists('preload')) {
    function preload()
    {
        return view()->make('cms::layouts.preload')->render();
    }
}
if (!function_exists('cleanArrayValues')) {
    function cleanArrayValues($array)
    {
        return array_map(function ($value) {
            return is_string($value) ? strip_tags($value) : $value;
        }, $array);
    }
}
if (!function_exists('init_goup')) {
    function init_goup()
    {

        return view()->make('cms::layouts.goup');

    }
}
if (!function_exists('init_popup')) {
    function init_popup()
    {
        $banners = get_banner('popup', 5);
        if ($banners) {
            return view()->make('cms::layouts.popup', compact('banners'));
        }
        return null;
    }
}
if (!function_exists('short_content')) {
    function short_content($content, $limit = 20)
    {
        // 1. Hapus semua tag HTML
        $text = strip_tags($content);

        // 2. Decode HTML entities (&nbsp;, &amp;, dll.)
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 3. Bersihkan spasi ganda
        $text = preg_replace('/\s+/', ' ', trim($text));

        // 4. Potong jadi array kata
        $words = explode(' ', $text);

        // 5. Ambil sesuai limit
        if (count($words) > $limit) {
            $words = array_slice($words, 0, $limit);
            return implode(' ', $words) . '...';
        }

        return implode(' ', $words);
    }
}
if (!function_exists('wrap_summernote_content')) {
    function wrap_summernote_content($content)
    {
        if (empty($content) || !is_string($content)) {
            return $content;
        }

        $trimmed = trim($content);
        if ($trimmed === '' || $trimmed === '<p><br></p>' || $trimmed === '<p></p>') {
            return $trimmed;
        }

        // Unwrap existing outer <div class="summernote-content">...</div> to avoid duplicate nesting
        while (preg_match('/^<div\s+class=["\'](?:[^"\']*\s+)?summernote-content(?:\s+[^"\']*)?["\']\s*>(.*)<\/div>$/si', $trimmed, $matches)) {
            $trimmed = trim($matches[1]);
        }

        return '<div class="summernote-content">' . $trimmed . '</div>';
    }
}
if (!function_exists('strip_summernote_wrap')) {
    function strip_summernote_wrap($content)
    {
        if (empty($content) || !is_string($content)) {
            return $content;
        }

        $trimmed = trim($content);
        while (preg_match('/^<div\s+class=["\'](?:[^"\']*\s+)?summernote-content(?:\s+[^"\']*)?["\']\s*>(.*)<\/div>$/si', $trimmed, $matches)) {
            $trimmed = trim($matches[1]);
        }

        return $trimmed;
    }
}
if (!function_exists('clean_summernote_content')) {
    function clean_summernote_content($content)
    {
        if (empty($content) || !is_string($content)) {
            return $content;
        }

        // 1. Bersihkan null byte, zero-width spaces, BOM, invisible marks, dan karakter kontrol
        $content = str_replace("\0", '', $content);
        $content = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}]/u', '', $content);
        $content = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $content);

        // 2. Hapus komentar HTML (<!-- ... -->)
        $content = preg_replace('/<!--[\s\S]*?-->/', '', $content);

        // 3. Hapus tag script, style, object, embed, applet, meta, link, base, form, button, input beserta isinya
        $content = preg_replace('/<\s*(?:script|style|object|embed|applet|meta|link|base|form|button|input)\b[^>]*>.*?<\s*\/\s*(?:script|style|object|embed|applet|meta|link|base|form|button|input)\s*>/is', '', $content);
        $content = preg_replace('/<\s*(?:script|style|object|embed|applet|meta|link|base|form|button|input)\b[^>]*\/?>/is', '', $content);

        // 4. Hapus seluruh atribut event handler on* (onclick, onload, onerror, onmouseover, dll.)
        $content = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(["\'][^"\']*["\']|[^\s>]+)/is', '', $content);

        // 5. Hapus URI skema berbahaya javascript:, vbscript:, data:text/html pada href, src, dsb.
        $content = preg_replace('/\s+(href|src|action|formaction|poster|background)\s*=\s*["\']\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"\']*["\']/is', ' $1="#"', $content);
        $content = preg_replace('/\s+(href|src|action|formaction|poster|background)\s*=\s*(?:javascript|vbscript):[^\s>]*/is', ' $1="#"', $content);

        // 6. Hapus CSS expression() atau behavior dalam inline style
        $content = preg_replace('/\s+style\s*=\s*["\'][^"\']*(?:expression|behavior|javascript|vbscript)[^"\']*["\']/is', '', $content);

        return $content;
    }
}
if (!function_exists('utf8_clean')) {
    function utf8_clean($data)
    {
        if (is_array($data)) {
            return array_map('utf8_clean', $data);
        }
        if (!is_string($data) || empty($data)) {
            return $data;
        }
        if (mb_check_encoding($data, 'UTF-8')) {
            $cleaned = $data;
        } else {
            $converted = mb_convert_encoding($data, 'UTF-8', 'Windows-1252, ISO-8859-1, UTF-8');
            if (!mb_check_encoding($converted, 'UTF-8')) {
                $converted = mb_convert_encoding($converted, 'UTF-8', 'UTF-8');
            }
            $cleaned = $converted;
        }
        return preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\x{200E}\x{200F}\x{202A}-\x{202E}\x{2060}]/u', '', $cleaned);
    }
}
if (!function_exists('init_wabutton')) {
    function init_wabutton()
    {
        return view()->make('cms::layouts.floatwa')->render();
    }
}
if (!function_exists('init_accessibility')) {
    function init_accessibility()
    {
        return view()->make('cms::layouts.accessibility')->render();
    }
}
if (!function_exists('init_welcome_speech')) {
    function init_welcome_speech()
    {
        return view()->make('cms::layouts.welcome_speech')->render();
    }
}
if (!function_exists('init_reading_progress')) {
    function init_reading_progress($force = false)
    {
        if (!config('modules.data') && !$force) {
            return '';
        }
        static $rendered = false;
        if ($rendered) {
            return '';
        }
        $rendered = true;
        return view()->make('cms::layouts.reading_progress')->render();
    }
}
if (!function_exists('detail_tts_button')) {
    function detail_tts_button($post = null)
    {
        if (!$post && isset($GLOBALS['detail'])) {
            $post = $GLOBALS['detail'];
        }
        return $post?->tts_button ?? '';
    }
}
if (!function_exists('init_brand_footer')) {
    function init_brand_footer()
    {
        $isMultisite = config('modules.multisite_enabled');
        $isTenant = $isMultisite && function_exists('is_main_domain') && !is_main_domain();

        if ($isTenant) {
            if (get_option('show_master_brand', '1') == '0' || empty(get_option('brand_name')) && empty(get_option('brand_url'))) {
                return '';
            }
        }

        if (\Illuminate\Support\Facades\View::exists('cms::layouts.brand_footer')) {
            return \Illuminate\Support\Facades\View::make('cms::layouts.brand_footer')->render();
        }


    }
}

if (!function_exists('page_name')) {
    /** Judul halaman, dan bila diisi, meta description-nya. Tanpa deskripsi dipakai kalimat bawaan "Lihat ... di ...". */
    function page_name($name, $description = null)
    {
        config(['modules.page_name' => $name, 'modules.page_description' => $description]);
    }
}
if (!function_exists('plugin_page_name')) {
    function plugin_page_name($title, $description = null, $thumbnail = null)
    {
        config([
            'modules.plugin_seo' => [
                'title' => $title,
                'description' => $description,
                'thumbnail' => $thumbnail
            ]
        ]);
    }
}
if (!function_exists('init_plugin_meta_header')) {
    function init_plugin_meta_header()
    {
        $seo = config('modules.plugin_seo');
        $site_title = get_option('site_title') && strlen(get_option('site_title')) > 0 ? get_option('site_title') : 'Your Website Title';
        $site_desc = get_option('site_description');
        $site_meta_keyword = get_option('site_meta_keyword') ?? 'Situs Resmi, Cara Buat, Buat Website';

        if ($seo) {
            $title = $seo['title'] ? $seo['title'] : 'Untitled';
            $description = $seo['description'] ?: $site_desc;
            $thumbnail = $seo['thumbnail'] ?: url(get_option('preview') && media_exists(get_option('preview')) ? get_option('preview') : noimage());
        }

        $data = [
            'title' => $title ?? 'Untitled',
            'description' => $description ?? null,
            'keywords' => $site_meta_keyword,
            'thumbnail' => $thumbnail ?? url(get_option('preview') && media_exists(get_option('preview')) ? get_option('preview') : noimage()),
            'url' => request()->fullUrl(),
        ];

        return \Illuminate\Support\Facades\View::make('cms::layouts.plugin_seo', $data)->render();
    }
}
if (!function_exists('init_meta_header')) {
    function init_meta_header()
    {
        $get_page_name = config('modules.page_name');
        $data = config('modules.data') ?? false;
        $site_title = get_option('site_title') && strlen(get_option('site_title')) > 0 ? get_option('site_title') : 'You Website Title';
        $site_desc = get_option('site_description');
        $site_meta_keyword = get_option('site_meta_keyword') ?? 'Stus Resmi, Cara Buat, Buat Website';
        $site_meta_description = get_option('site_meta_description');
        if ($data) {
            $data['site_keyword'] = $site_meta_keyword;
            return view()->make('cms::layouts.seo', set_header_seo($data));
        } else {
            $page = request()->page ? ' Halaman ' . request()->page : '';

            if (get_post_type() && request()->segment(1) != 'search' && !request()->is('/')) {

                if (request()->segment(2) == 'archive' || request()->segment(2) == 'category' || request()->segment(1) == 'tags' || (get_module(get_post_type())?->form?->post_parent)) {
                    $pn = $get_page_name . $page;
                } else {
                    $pn = $get_page_name . $page;
                }
            } elseif (request()->is('search') || request()->is('search/*') && get_option('disable_search','N') === 'N') {

                $slug = request()->slug ?? request()->segment(2);
                if ($slug && preg_match('/^[a-zA-Z0-9\-]+$/', $slug)) {
                    $pn = 'Hasil Pencarian "' . ucwords(str_replace('-', ' ', $slug)) . '"' . $page;
                } elseif (empty($slug)) {
                    $pn = ($get_page_name ?? 'Pencarian') . $page;
                } else {
                    $pn = null;
                }
            } elseif (request()->is('author') || request()->is('author/*')) {
                $pn = $get_page_name . $page;
            } else {
                $pn = $get_page_name ? $get_page_name . $page : null;
            }
            $data = [
                'description' => config('modules.page_description') ?: ($pn ? 'Lihat ' . $pn . ' di ' . $site_title : (!request()->is('/') ? 'Halaman tidak ditemukan' : ($site_meta_description ?? $site_desc))),
                'title' => $pn ? $pn : (!request()->is('/') ? 'Halaman tidak ditemukan' : $site_title . ($site_desc ? ' - ' . $site_desc : '')),
                'keywords' => $site_meta_keyword,
                'thumbnail' => url(get_option('preview') && media_exists(get_option('preview')) ? get_option('preview') : noimage()),
                'url' => request()->fullUrl(),
            ];
            return View::make('cms::layouts.seo', $data ?? [null])->render();
        }
    }
}
if (!function_exists('clean_url')) {
    function clean_url(string $url, string $action = 'http'): string
    {
        // Normalisasi spasi & trim
        $url = trim($url);

        // Regex cek prefix http atau https
        $hasHttp = preg_match('#^https?://#i', $url);

        if ($action === 'http') {
            // Tambah https:// kalau belum ada http:// atau https://
            if (!$hasHttp) {
                $url = 'https://' . $url;
            }
        } elseif ($action === 'nohttp') {
            // Hapus http:// atau https:// kalau ada
            if ($hasHttp) {
                $url = preg_replace('#^https?://#i', '', $url);
            }
        }

        return $url;
    }
}
if (!function_exists('get_menu')) {
    function get_menu($name)
    {
        $name = strtolower($name);
        static $menus = [];
        static $recached = [];
        $cacheKey = get_current_host() . ':menu';
        // Hanya ambil dari cache jika belum ada di static
        if (!isset($menus[$cacheKey])) {
            // Cek apakah cache ada dan ambil sekaligus
            $cachedData = Cache::get($cacheKey);
            if ($cachedData !== null) {
                $menus[$cacheKey] = $cachedData;
                $needsRecache = false;
            } else {
                $needsRecache = true;
            }
        } else {
            $needsRecache = false;
        }

        // Cek apakah menu dengan nama $name ada
        if (
            !$needsRecache &&
            !array_key_exists($name, $menus[$cacheKey] ?? [])
        ) {
            $menuQuery = \Leazycms\Web\Models\Post::query()
                ->whereType('menu')
                ->whereStatus('publish')
                ->where(function ($q) use ($name) {
                    $q->where('slug', $name)
                        ->orWhereHas('category', function ($q2) use ($name) {
                            $q2->where('name', $name);
                        });
                });
            if (config('modules.multisite_enabled')) {
                $menuQuery->whereTenantId(tenant()->id);
            }
            $needsRecache = $menuQuery->exists();
        }

        if ($needsRecache && empty($recached[$cacheKey])) {
            recache_menu();
            unset($menus[$cacheKey]);
            $recached[$cacheKey] = true;
            // Ambil lagi dari cache setelah recache
            $menus[$cacheKey] = Cache::get($cacheKey, []);
        }

        // Pastikan static $menus sudah diisi
        if (!isset($menus[$cacheKey])) {
            $menus[$cacheKey] = Cache::get($cacheKey, []);
        }

        $menu = $menus[$cacheKey][$name] ?? [];
        $menuIndex = [];
        foreach ($menu as $item) {
            $menuIndex[$item['menu_id'] ?? 0] = [
                'id' => (int) $item['menu_id'] ?? 0,
                'name' => $item['menu_name'] ?? '',
                'icon' => $item['menu_icon'] ?? '',
                'url' => link_menu($item['menu_link'] ?? '/'),
                'link' => link_menu($item['menu_link'] ?? '/'),
                'parent' => $item['menu_parent'] ?? 0,
                'description' => $item['menu_description'] ?? '',
                'sub' => [],
            ];
        }
        $menuTree = [];
        foreach ($menuIndex as $id => &$item) {
            if ($item['parent'] == 0) {
                $menuTree[] = &$item;
            } elseif (isset($menuIndex[$item['parent']])) {
                $menuIndex[$item['parent']]['sub'][] = &$item;
            }
        }
        return collect(json_decode(json_encode($menuTree)));
    }
}
if (!function_exists('api_key')) {
    function api_key()
    {
        return config('modules.env_key') ? md5(enc64(config('modules.env_key'))) : null;
    }
}
if (!function_exists('load_default_module')) {

    function load_default_module()
    {
        $default = [
            'berita' => ['active' => true],
            'menu' => ['active' => true],
            'banner' => ['active' => true],
            'page' => ['active' => true],
        ];
        if (config('modules.app_master')) {
            $default['sites'] = ['active' => true];
        }
        use_module($default);
    }
}
if (!function_exists('paginate')) {
    function paginate($items, $perpage = false)
    {
        $perPage = (int) $perpage ?: per_halaman();
        $page = request()->page ?: (\Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1);
        $items = $items instanceof \Illuminate\Support\Collection ? $items : \Illuminate\Support\Collection::make($items);
        return new \Illuminate\Pagination\LengthAwarePaginator($items->forPage($page, $perPage), $items->count(), $perPage, $page, ['path' => URL::current()]);
    }
}
if (!function_exists('get_post')) {
    function get_post()
    {
        return new \Leazycms\Web\Models\Post;
    }
}
if (!function_exists('_loop')) {
    function _loop($r)
    {
        return (!empty($r->data_loop)) ? json_decode($r->data_loop) : array();
    }
}
if (!function_exists('_us')) {
    function _us($val)
    {
        return trim(preg_replace('/[^a-zA-Z0-9]+/', '_', strtolower((string) $val)), '_');
    }
}
if (!function_exists('time_to_path')) {
    function time_to_path()
    {
        return date('Y') . '/' . date('m') . '/' . date('d');
    }
}
if (!function_exists('isImage')) {

    function isImage($src)
    {
        if (is_file($src))
            return str_contains($src->getClientMimeType(), 'image') ? true : false;
        return str_contains($src, 'image') ? true : false;
    }
}
if (!function_exists('web_layout')) {
    function web_layout()
    {
        return "cms::layouts.layout";
    }
}
if (!function_exists('notification')) {
    function notifications()
    {
        return new \Leazycms\Web\Models\Notification;
    }
}

if (!function_exists('mime_thumbnail')) {
    function mime_thumbnail($file)
    {
        $mimeArray = Symfony\Component\Mime\MimeTypes::getDefault()->getMimeTypes(pathinfo($file, PATHINFO_EXTENSION));
        $mime = $mimeArray[0] ?? 'default'; // Ambil MIME type pertama atau 'default' jika array kosong

        return match ($mime) {
            'application/x-zip-compressed',
            'application/zip' => '/backend/images/archive.png',

            'image/jpeg',
            'image/png' => '/media/' . $file,

            'application/pdf' => '/backend/images/pdf.png',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => '/backend/images/word.png',

            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => '/backend/images/excel.png',

            'application/octet-stream' => '/backend/images/unknown.png',

            default => '/backend/images/default.png',
        };
    }
}


if (!function_exists('recache_banner')) {
    function recache_banner()
    {
        $posts = \Leazycms\Web\Models\Post::with('category')
            ->onType('banner')
            ->published();
        if (config('modules.multisite_enabled')) {
            $posts->whereTenantId(tenant()->id);
        }
        $posts = $posts->select('media', 'redirect_to', 'title', 'category_id', 'media_description')->get();
        // Group by category name and map the results
        $result = $posts->groupBy('category.slug') // Asumsikan 'name' adalah atribut pada model kategori
            ->mapWithKeys(function ($items, $categoryName) {
                return [
                    $categoryName => $items->map(function ($item) {
                        return [
                            'image' => $item->media,
                            'name' => $item->title,
                            'description' => $item->media_description ?? null,
                            'link' => $item->redirect_to,
                        ];
                    })->toArray()
                ];
            })->toArray();
        $cacheKey = get_current_host() . ':banner';
        cache()->forget($cacheKey);
        cache()->rememberForever($cacheKey, function () use ($result) {
            return $result;
        });
    }
}
if (!function_exists('recache_menu')) {
    function recache_menu()
    {
        $cacheKey = get_current_host() . ':menu';
        $menu = \Leazycms\Web\Models\Post::with('category')->whereType('menu')->whereStatus('publish')->select('id', 'category_id', 'slug', 'data_loop');

        if (config('modules.multisite_enabled')) {
            $menu->whereTenantId(tenant()->id);
        }

        $menuArray = [];
        foreach ($menu->get() as $item) {
            $key = $item->category ? strtolower($item->category->name) : strtolower($item->slug);
            $menuArray[$key] = is_string($item->data_loop) ? json_decode($item->data_loop, true) : $item->data_loop;
        }

        cache()->forget($cacheKey);
        return cache()->rememberForever($cacheKey, function () use ($menuArray) {
            return $menuArray;
        });
    }
}
function put_image($src, $path)
{
    $img = \Intervention\Image\Facades\Image::make($src)->encode('jpg', 90);
    $location = \Illuminate\Support\Facades\Storage::path($path);
    $name = str(pathinfo($src->getClientOriginalName(), PATHINFO_FILENAME) . ' ' . str()->random(4))->slug() . '.' . $src->getClientOriginalExtension();
    $img->resize(null, 800, function ($constraint) {
        $constraint->aspectRatio();
        $constraint->upsize();
    });
    $img->save($location . '/' . $name, 60);
    return $path . '/' . $name;
}
if (!function_exists('add_default_category')) {
    function add_default_category(array $categories)
    {
        $existing = config('modules.default_category', []);
        foreach ($categories as $type => $cats) {
            if (!isset($existing[$type])) {
                $existing[$type] = [];
            }
            if (is_array($cats)) {
                $existing[$type] = array_unique(array_merge($existing[$type], $cats));
            }
        }
        config(['modules.default_category' => $existing]);
    }
}
if (!function_exists('admin_only')) {
    /**
     * Hentikan permintaan bila penggunanya bukan admin. Panggil di baris pertama, di luar try/catch.
     */
    function admin_only()
    {
        return request()->user()?->isAdmin() ?: deny_access('Akses Terbatas untuk administrator');
    }
}
if (!function_exists('deny_access')) {
    /**
     * Hentikan permintaan: kembali ke dasbor dengan pesan, atau 403 untuk JSON.
     */
    function deny_access(string $message): never
    {
        // Harus dilempar: redirect()->send() tidak menghentikan kode di bawah pemanggilnya
        throw new \Illuminate\Http\Exceptions\HttpResponseException(
            request()->expectsJson()
                ? response()->json(['message' => $message], 403)
                : to_route('panel.dashboard')->with('danger', $message)
        );
    }
}
if (!function_exists('_tohref')) {
    function _tohref($href, $val)
    {
        return '<a target="_blank" href="' . strip_tags($href) . '">' . $val . '</a>';
    }
}
if (!function_exists('init_modal_upload')) {
    function init_modal_upload()
    {
        return view('cms::backend.layout.upload_modal')->render();
    }
}
if (!function_exists('banner_here')) {
    function banner_here($name, $data)
    {
        return Auth::user()?->level == 'admin' ? View::make('cms::layouts.banner', ['banner' => $name, 'data' => $data]) : null;
    }
}

if (!function_exists('get_banner')) {
    function get_banner($name, $limit = 1)
    {
        static $requestCache = [];
        static $recached = [];
        $cacheKey = get_current_host() . ':banner';

        // Hanya ambil dari cache jika belum ada di static
        if (!isset($requestCache[$cacheKey])) {
            // Cek dan ambil dari cache sekaligus
            $cachedData = cache()->get($cacheKey);
            if ($cachedData !== null) {
                $requestCache[$cacheKey] = $cachedData;
                $needsRecache = false;
            } else {
                $needsRecache = true;
            }
        } else {
            $needsRecache = false;
        }

        // Cek apakah banner dengan nama $name ada
        if (
            !$needsRecache &&
            !array_key_exists($name, $requestCache[$cacheKey] ?? [])
        ) {
            $bannerQuery = \Leazycms\Web\Models\Post::query()
                ->select('id')
                ->whereType('banner')
                ->whereStatus('publish')
                ->whereHas('category', function ($query) use ($name) {
                    $query->where('slug', $name);
                });
            if (config('modules.multisite_enabled')) {
                $bannerQuery->whereTenantId(tenant()->id);
            }
            $needsRecache = $bannerQuery->exists();
        }

        if ($needsRecache && empty($recached[$cacheKey])) {
            recache_banner();
            unset($requestCache[$cacheKey]);
            $recached[$cacheKey] = true;
            // Ambil lagi dari cache setelah recache
            $requestCache[$cacheKey] = cache()->get($cacheKey) ?? [];
        }

        // Pastikan static $requestCache sudah diisi
        if (!isset($requestCache[$cacheKey])) {
            $requestCache[$cacheKey] = cache()->get($cacheKey) ?? [];
        }

        $banners = $requestCache[$cacheKey][$name] ?? null;

        if (!$banners) {
            return $limit > 1 ? [] : null;
        }

        $result = collect($banners)->map(fn($r) => (object) [
            'image' => $r['image'] ?? $r->image ?? noimage(),
            'link' => $r['link'] ?? $r->link ?? null,
            'name' => $r['name'] ?? $r->name ?? null,
            'description' => $r['description'] ?? $r->description ?? null,
        ]);

        return $limit > 1 ? $result->take($limit)->all() : $result->first();
    }
}
if (!function_exists('banner_here')) {
    function banner_here($name)
    {
    }
}
if (!function_exists('get_client_ip')) {

    function get_client_ip()
    {
        return \Leazycms\Web\Support\ClientIp::of(request());
    }
}

if (!function_exists('get_ip_info')) {
    function get_ip_info($ip)
    {
        if (empty($ip) || in_array($ip, ['127.0.0.1', '::1', 'localhost'], true)) {
            return [];
        }

        // Jangan lookup jika merupakan IP private/lokal
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return [];
        }

        try {
            return \Illuminate\Support\Facades\Cache::remember('ip_location_' . $ip, now()->addDays(7), function () use ($ip) {
                if (class_exists(\Stevebauman\Location\Facades\Location::class)) {
                    $data = \Stevebauman\Location\Facades\Location::get($ip);
                    return $data ? [
                        'countryCode' => str($data->countryCode ?? '')->lower(),
                        'country' => $data->countryName ?? null,
                        'city' => $data->cityName ?? null,
                        'region' => $data->regionName ?? null,
                    ] : [];
                }
                return [];
            });
        } catch (\Throwable $e) {
            return [];
        }
    }
}
if (!function_exists('browser')) {

    function browser()
    {
        $userAgent = request()->header('User-Agent');

        if (strpos($userAgent, 'MSIE') !== false) {
            $browser = 'Internet Explorer';
        } elseif (strpos($userAgent, 'Trident') !== false) {
            $browser = 'Internet Explorer';
        } elseif (strpos($userAgent, 'Firefox') !== false) {
            $browser = 'Mozilla Firefox';
        } elseif (strpos($userAgent, 'Chrome') !== false) {
            $browser = 'Google Chrome';
        } elseif (strpos($userAgent, 'Safari') !== false) {
            $browser = 'Apple Safari';
        } elseif (strpos($userAgent, 'Opera') !== false || strpos($userAgent, 'OPR') !== false) {
            $browser = 'Opera';
        } else {
            $browser = 'Unknown';
        }

        return $browser;
    }
}
if (!function_exists('os')) {
    function os()
    {
        $userAgent = request()->header('User-Agent');

        if (strpos($userAgent, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (strpos($userAgent, 'Macintosh') !== false) {
            $os = 'Mac OS';
        } elseif (strpos($userAgent, 'Android') !== false) {
            $os = 'Android';
        } elseif (strpos($userAgent, 'iOS') !== false) {
            $os = 'iOS';
        } elseif (strpos($userAgent, 'Linux') !== false) {
            $os = 'Linux';
        } else {
            $os = 'Unknown OS';
        }
        return $os;
    }
}
if (!function_exists('device')) {
    function device()
    {
        $userAgent = request()->header('User-Agent');

        if (strpos($userAgent, 'Mobi') !== false) {
            $deviceType = 'Mobile';
        } else {
            $deviceType = 'Desktop';
        }

        return $deviceType;
    }
}
if (!function_exists('is_local')) {
    function is_local()
    {
        return request()->ip() == '127.0.0.1' || request()->ip() == '::1' || config('app.env') == 'local' ? true : false;
    }
}
if (!function_exists('make_custom_view')) {
    function make_custom_view($id, $content)
    {
        $data = $content;
        $path = resource_path('views/custom_view');
        if (!is_dir($path)) {
            mkdir($path);
        }
        $file = $path . '/' . $id . '.blade.php';
        $myfile = fopen($file, "w") or die("Unable to open file!");
        fwrite($myfile, $data);
        fclose($myfile);
    }
}
if (!function_exists('get_custom_view')) {
    function get_custom_view($id)
    {
        foreach ([0 => resource_path('views/custom_view'), 1 => resource_path('views/custom_view/' . _us(request()->getHost()))] as $k => $row) {
            if (!is_dir($row)) {
                mkdir($row);
                if ($k == 1) {
                    file_put_contents(resource_path('views/custom_view/' . _us(request()->getHost()) . '/' . $id . '.blade.php'), '<html></html>');
                }
            }
        }


        $file = resource_path('views/custom_view/' . _us(request()->getHost()) . '/' . $id . '.blade.php');
        if (!file_exists($file)) {
            file_put_contents(resource_path('views/custom_view/' . _us(request()->getHost()) . '/' . $id . '.blade.php'), '<html></html>');
        }

        $fn = fopen($file, "r");
        $l = '';
        while (!feof($fn)) {
            $result = fgets($fn);
            $l .= $result;
        }
        fclose($fn);
        return $l;
    }
}
if (!function_exists('db_connected')) {
    function db_connected()
    {
        try {
            \Illuminate\Support\Facades\DB::connection()->getPDO();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
if (!function_exists('isHomePage')) {
    function isHomePage()
    {
        return request()->is('/') ? true : false;
    }
}
if (!function_exists('get_tgl')) {
    function get_tgl($tanggal, $type)
    {
        $hari_array = array(
            'Minggu',
            'Senin',
            'Selasa',
            'Rabu',
            'Kamis',
            'Jumat',
            'Sabtu'
        );
        $bulan = array(
            1 => 'Jan',
            'Feb',
            'Mar',
            'Apr',
            'Mei',
            'Jun',
            'Jul',
            'Agu',
            'Sep',
            'Okt',
            'Nov',
            'Des'
        );
        $pecahkan = explode('-', date('d-m-Y', strtotime($tanggal)));

        // variabel pecahkan 0 = tanggal
        // variabel pecahkan 1 = bulan
        // variabel pecahkan 2 = tahun
        return match (true) {
            $type == 'day' => $hari_array[date('w', strtotime($tanggal))],
            $type == 'year' => $pecahkan[2],
            $type == 'monthyear' => $bulan[(int) $pecahkan[1]] . ' ' . $pecahkan[2],
            $type == 'month' => $bulan[(int) $pecahkan[1]],
            $type == 'date' => $pecahkan[0],
            $type == 'datemonth' => $pecahkan[0] . ' ' . $bulan[(int) $pecahkan[1]],
            default => null
        };
    }
}


if (!function_exists('system_keyword')) {
    function system_keyword($keyword)
    {
        $module_keyword = collect(get_module())->pluck('name')->toArray();
        return in_array(strtolower(strip_tags($keyword)), $module_keyword) ? true : false;
    }
}
if (!function_exists('link_menu')) {
    function link_menu($menu = false)
    {
        if ($menu) {
            if (str($menu)->contains('http')) {
                return $menu;
            } else {
                return url($menu);
            }
        }

        return null;
    }
}

if (!function_exists('is_search_enabled')) {
    function is_search_enabled()
    {
        return get_option('disable_search') !== 'Y';
    }
}

if (!function_exists('keyword_search')) {
    function keyword_search($keywords)
    {
        $link = null;
        $searchEnabled = is_search_enabled();
        foreach (explode(',', trim($keywords ?? ' ')) as $row) {
            $row = trim($row);
            if (empty($row))
                continue;
            if ($searchEnabled) {
                $link .= '<a href="' . url('search/' . str($row)->slug()) . '">#' . $row . '</a>, ';
            } else {
                $link .= '<span>#' . $row . '</span>, ';
            }
        }
        return rtrim(trim($link), ',');
    }
}
if (!function_exists('share_button')) {
    function share_button()
    {
        return view()->make('cms::share.button', ['url' => request()->fullUrl()]);
    }
}



if (!function_exists('webnotfound')) {
    function webnotfound()
    {
        $html = '<!doctype html>
    <html>
    <head>
    <title>Web Not Found</title>
    <meta charset="utf-8"/>
    <meta name="robots" content="noindex"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
      body { text-align: center; padding: 150px; }
      h1 { font-size: 50px; }
      body { font: 20px Helvetica, sans-serif; color: #333; }
      article { display: block; text-align: left; width: 650px; margin: 0 auto; }
      a { color: #dc8100; text-decoration: none; }
      a:hover { color: #333; text-decoration: none; }
    </style>
    </head>
    <body>
    <article>
        <h1>Web Not Found</h1>
        <div>
            <p>Mohon maaf untuk saat ini domain "<b>' . url('/') . '</b>" tidak ditemukan sebagai web aktif pada server kami. Silahkan hubungi administrator.</p>
        </div>
    </article>
    </body>
    </html>';
        throw new \Illuminate\Http\Exceptions\HttpResponseException(
            response($html, 404)->header('Content-Type', 'text/html')
        );
    }
}
if (!function_exists('getRateLimiterKey')) {
    function getRateLimiterKey($req)
    {
        // Modify this method to create a unique key based on IP and session ID
        return md5(get_client_ip() . '|' . $req->userAgent() . '|' . request()->fullUrl() . '|' . $req->header('referer'));
    }
}
if (!function_exists('add_extension')) {
    function add_extension($arr)
    {
        // Mengambil array yang sudah ada di konfigurasi
        $exist_extension = config('modules.extension_module', []);

        // Menambahkan elemen baru ke array yang sudah ada
        $exist_extension[] = $arr; // Bisa juga menggunakan array_push

        // Mengupdate konfigurasi secara runtime
        config(['modules.extension_module' => $exist_extension]);

        // Mengembalikan array yang sudah diperbarui jika diperlukan
    }
}

if (!function_exists('add_plugin_admin_route')) {
    function add_plugin_admin_route($config)
    {
        $pluginSlug = '';
        if (isset($config['plugin'])) {
            $pluginSlug = $config['plugin'];
            unset($config['plugin']);
        } else {
            $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
            $caller = $bt[0]['file'] ?? '';
            if (preg_match('/plugins[\\\\\/]([^\\\\\/]+)[\\\\\/]/i', $caller, $matches)) {
                $pluginSlug = $matches[1];
            }
        }

        if ($pluginSlug) {
            $config['path'] = $pluginSlug . ($config['path'] == '/' ? '' : '/' . ltrim($config['path'], '/'));
        }

        add_route('admin', $config);
    }
}

if (!function_exists('add_plugin_public_route')) {
    function add_plugin_public_route($config)
    {
        $pluginSlug = '';
        if (isset($config['plugin'])) {
            $pluginSlug = $config['plugin'];
            unset($config['plugin']);
        } else {
            $bt = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1);
            $caller = $bt[0]['file'] ?? '';
            if (preg_match('/plugins[\\\\\/]([^\\\\\/]+)[\\\\\/]/i', $caller, $matches)) {
                $pluginSlug = $matches[1];
            }
        }

        if (!$pluginSlug) {
            add_route('public', $config);
            return;
        }

        // Main domain route
        $mainConfig = $config;
        $mainConfig['name'] = $config['name'] . '.main';
        $mainConfig['path'] = $pluginSlug . ($config['path'] == '/' ? '' : '/' . ltrim($config['path'], '/'));
        add_route('public', $mainConfig);

        // Custom domain route
        $customConfig = $config;
        $customConfig['name'] = $config['name'] . '.custom';
        $customConfig['path'] = ltrim($config['path'], '/');
        if ($customConfig['path'] == '') {
            $customConfig['path'] = '/';
        }

        $domain = get_option($pluginSlug . '-domain');
        if (!empty($domain)) {
            $customConfig['domain'] = $domain;
            add_route('public', $customConfig);
        }
    }
}

if (!function_exists('plugin_route')) {
    function plugin_route($name, $parameters = [], $absolute = true)
    {
        $host = request()->getHost();

        // Cek apakah host saat ini adalah custom domain milik plugin apa pun
        $isCustom = is_plugin_domain($host);

        // Jika ada custom domain dan diakses melalui custom domain tersebut, gunakan rute .custom
        $routeName = $name . ($isCustom ? '.custom' : '.main');

        if (\Illuminate\Support\Facades\Route::has($routeName)) {
            return route($routeName, $parameters, $absolute);
        }

        // Fallback ke rute asli jika tidak ditemukan
        return route($name, $parameters, $absolute);
    }
}

if (!function_exists('need_sync_dummy')) {
    function need_sync_dummy()
    {
        $currentType = get_post_type();
        if (!$currentType)
            return false;

        $dummyFile = \Leazycms\Web\Services\DummyGenerator::getDummyFilePath($currentType);
        if ($dummyFile && file_exists($dummyFile)) {
            $dummyData = json_decode(file_get_contents($dummyFile), true);
            if ($dummyData) {
                $categories = $dummyData['categories'] ?? null;
                $posts = $dummyData['posts'] ?? null;

                if (is_array($categories) && count($categories) > 0) {
                    $existingCatSlugs = array_fill_keys(
                        \Leazycms\Web\Models\Category::onType($currentType)->whereNotNull('slug')->pluck('slug')->filter(fn($s) => is_string($s) && $s !== '')->all(),
                        true
                    );
                    foreach ($categories as $cat) {
                        $type = $cat['type'] ?? $currentType;
                        if ($type === $currentType) {
                            $slug = $cat['slug'] ?? \Illuminate\Support\Str::slug($cat['name'] ?? '');
                            if ($slug && !isset($existingCatSlugs[$slug])) {
                                return true;
                            }
                        }
                    }
                }

                if (is_array($posts) && count($posts) > 0) {
                    $existingPostSlugs = array_fill_keys(
                        \Leazycms\Web\Models\Post::onType($currentType)->whereNotNull('slug')->pluck('slug')->filter(fn($s) => is_string($s) && $s !== '')->all(),
                        true
                    );
                    foreach ($posts as $post) {
                        $type = $post['type'] ?? $currentType;
                        if ($type === $currentType) {
                            $slug = $post['slug'] ?? \Illuminate\Support\Str::slug($post['title'] ?? '');
                            if ($slug && !isset($existingPostSlugs[$slug])) {
                                return true;
                            }
                        }
                    }
                }
            }
        }

        // Smart Dummy Fallback: Jika tidak ada data sama sekali untuk tipe ini di DB, 
        // kita selalu bisa menampilkan tombol untuk men-generate data pintar (smart dummy).
        if (!\Leazycms\Web\Models\Post::onType($currentType)->exists()) {
            return true;
        }

        return false;
    }
}

if (!function_exists('tenant_post_publish_limit')) {
    /**
     * Mendapatkan batas maksimal publish post untuk tenant multisite.
     * Hanya berlaku pada multisite (bukan main domain).
     * 
     * @param string|null $type
     * @return int 0 jika UNLIMITED (atau single-site/main domain), atau angka > 0 jika dibatasi.
     */
    function tenant_post_publish_limit($type = null)
    {
        // Pembatasan HANYA berlaku di mode multisite dan bukan di domain utama
        if (!config('modules.multisite_enabled') || is_main_domain()) {
            return 0; // Unlimited untuk main domain atau non-multisite
        }

        // Tipe menu dikecualikan dari pembatasan kuota
        if ($type === 'menu') {
            return 0;
        }

        // Jika tenant memiliki opsi unlimited_posts = '1', maka tanpa batasan
        if ((string) get_option('unlimited_posts', '0') === '1') {
            return 0;
        }

        // Ambil opsi limit_publish dari options tenant
        $limit = get_option('limit_publish');

        // Jika tidak diset atau bernilai 0 / negatif, maka unlimited
        if ($limit === null || $limit === '' || (int) $limit <= 0) {
            return 0;
        }

        return (int) $limit;
    }
}

if (!function_exists('check_tenant_post_publish_limit')) {
    /**
     * Memeriksa apakah tenant melebihi batas limit publikasi post.
     *
     * @param string $type Tipe post
     * @param int|array|null $excludeId ID post yang sedang diedit (diabaikan dari hitungan)
     * @param int $addingCount Jumlah post yang akan dipublish
     * @return array ['allowed' => bool, 'limit' => int, 'current' => int, 'message' => string]
     */
    function check_tenant_post_publish_limit($type, $excludeId = null, $addingCount = 1)
    {
        if ($type === 'menu') {
            return ['allowed' => true, 'limit' => 0, 'current' => 0, 'message' => ''];
        }

        $limit = tenant_post_publish_limit($type);
        if ($limit <= 0) {
            return ['allowed' => true, 'limit' => 0, 'current' => 0, 'message' => ''];
        }

        $currentCount = \Leazycms\Web\Models\Post::onType($type)
            ->where('status', 'publish')
            ->when($excludeId, function ($q) use ($excludeId) {
                if (is_array($excludeId)) {
                    $q->whereNotIn('id', $excludeId);
                } else {
                    $q->where('id', '!=', $excludeId);
                }
            })
            ->count();

        if (($currentCount + $addingCount) > $limit) {
            $moduleInfo = function_exists('get_module') ? get_module($type) : null;
            $typeTitle = $moduleInfo->title ?? ucfirst($type);
            $msg = "Batas publikasi untuk {$typeTitle} telah mencapai kuota maksimal ({$limit} post). Silakan upgrade paket Anda di Dashboard untuk membuka akses posting tanpa batas.";
            return [
                'allowed' => false,
                'limit' => $limit,
                'current' => $currentCount,
                'message' => $msg
            ];
        }

        return ['allowed' => true, 'limit' => $limit, 'current' => $currentCount, 'message' => ''];
    }
}

if (!function_exists('build_email_html')) {
    /**
     * Membangun format template HTML email responsif standar Web Builder dengan identitas resmi
     */
    function build_email_html($data = [])
    {
        $siteName = $data['brand_name'] ?? get_option('site_name') ?? config('app.name', 'Web Builder Indonesia');
        $title = $data['title'] ?? 'Pemberitahuan Sistem';
        $subtitle = $data['subtitle'] ?? '';
        $body = $data['body'] ?? '';
        $infoTable = $data['info_table'] ?? [];
        $actionUrl = $data['action_url'] ?? null;
        $actionText = $data['action_text'] ?? 'Buka Tautan';
        $caution = $data['caution'] ?? null;
        $footerNotes = $data['footer_notes'] ?? 'Email ini dibuat dan dikirim otomatis oleh sistem Web Builder. Harap jangan membalas email ini secara langsung.';

        $tableHtml = '';
        if (!empty($infoTable) && is_array($infoTable)) {
            $tableHtml .= '<table style="width:100%;border-collapse:collapse;margin:20px 0;background-color:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;overflow:hidden;">';
            foreach ($infoTable as $label => $val) {
                $tableHtml .= '<tr>';
                $tableHtml .= '<td style="padding:10px 16px;border-bottom:1px solid #e2e8f0;color:#64748b;font-size:12px;font-weight:700;text-transform:uppercase;width:35%;">' . e($label) . '</td>';
                $tableHtml .= '<td style="padding:10px 16px;border-bottom:1px solid #e2e8f0;color:#0f172a;font-size:13px;font-weight:600;">' . $val . '</td>';
                $tableHtml .= '</tr>';
            }
            $tableHtml .= '</table>';
        }

        $buttonHtml = '';
        if ($actionUrl) {
            $buttonHtml = '
            <div style="text-align:center;margin:28px 0 16px 0;">
                <a href="' . e($actionUrl) . '" target="_blank" style="display:inline-block;padding:13px 30px;background:linear-gradient(135deg,#de1b1b 0%,#e11d48 50%,#be123c 100%);color:#ffffff;text-decoration:none;font-weight:800;font-size:14px;border-radius:12px;box-shadow:0 4px 14px rgba(225,29,72,0.35);letter-spacing:0.3px;">
                    ' . e($actionText) . ' &rarr;
                </a>
            </div>';
        }

        $cautionHtml = '';
        if ($caution) {
            $cautionHtml = '
            <div style="background-color:#fffbeb;border:1px solid #fef3c7;border-left:4px solid #f59e0b;padding:12px 16px;border-radius:8px;margin:20px 0;font-size:12px;color:#92400e;line-height:1.6;">
                <strong>⚠️ Keamanan Akun:</strong> ' . $caution . '
            </div>';
        }

        return '
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . e($title) . '</title>
</head>
<body style="margin:0;padding:0;background-color:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Helvetica,Arial,sans-serif;color:#1e293b;line-height:1.6;">
    <table style="width:100%;border-collapse:collapse;background-color:#f1f5f9;padding:30px 15px;">
        <tr>
            <td align="center">
                <table style="max-width:600px;width:100%;background-color:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 10px 25px rgba(0,0,0,0.06);border:1px solid #e2e8f0;margin:20px auto;text-align:left;">
                    <!-- Top Flag Accent -->
                    <tr>
                        <td style="height:6px;background:linear-gradient(90deg, #de1b1b 0%, #de1b1b 50%, #ffffff 50%, #ffffff 100%);"></td>
                    </tr>
                    <!-- Header -->
                    <tr>
                        <td style="padding:28px 32px 20px 32px;background-color:#ffffff;border-bottom:1px solid #f1f5f9;text-align:center;">
                            <span style="display:inline-block;padding:4px 14px;background-color:#fff1f2;color:#be123c;font-size:11px;font-weight:800;border-radius:20px;letter-spacing:0.5px;text-transform:uppercase;margin-bottom:12px;border:1px solid #ffe4e6;">
                                🇮🇩 ' . e($siteName) . '
                            </span>
                            <h1 style="margin:0;font-size:22px;font-weight:800;color:#0f172a;letter-spacing:-0.3px;">' . e($title) . '</h1>
                            ' . ($subtitle ? '<p style="margin:6px 0 0 0;font-size:13px;color:#64748b;">' . e($subtitle) . '</p>' : '') . '
                        </td>
                    </tr>
                    <!-- Body Content -->
                    <tr>
                        <td style="padding:28px 32px;font-size:14px;color:#334155;line-height:1.7;">
                            ' . $body . '
                            ' . $tableHtml . '
                            ' . $buttonHtml . '
                            ' . $cautionHtml . '
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td style="padding:20px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;text-align:center;font-size:11px;color:#94a3b8;line-height:1.6;">
                            <p style="margin:0 0 4px 0;">' . e($footerNotes) . '</p>
                            <p style="margin:0;font-weight:700;color:#64748b;">&copy; ' . date('Y') . ' ' . e($siteName) . ' &bull; Seluruh Hak Cipta Dilindungi.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
    }
}

if (!function_exists('send_mail')) {
    /**
     * Mengirim email dengan konfigurasi SMTP dinamis (dari database options atau .env)
     *
     * @param string|array $to Email penerima
     * @param string $subject Judul email
     * @param string $content Konten email (HTML string atau nama view blade)
     * @param array $data Data variabel jika menggunakan template blade
     * @param bool $isHtmlString Set true jika $content adalah HTML raw
     * @param bool $defer Set true untuk mengeksekusi pengiriman di latar belakang setelah response dikirim (instan tanpa loading)
     * @return bool True jika berhasil terkirim atau berhasil dijadwalkan
     */
    function send_mail($to, $subject, $content, $data = [], $isHtmlString = true, $defer = false)
    {
        $sendCallback = function () use ($to, $subject, $content, $data, $isHtmlString) {
            try {
                $smtpHost = get_option('wb_smtp_host') ?: get_option('smtp_host') ?: config('mail.mailers.smtp.host');
                $smtpPort = get_option('wb_smtp_port') ?: get_option('smtp_port') ?: config('mail.mailers.smtp.port');
                $smtpEnc = get_option('wb_smtp_encryption') ?: get_option('smtp_encryption') ?: config('mail.mailers.smtp.encryption', 'tls');
                $smtpUser = get_option('wb_smtp_user') ?: get_option('smtp_user') ?: config('mail.mailers.smtp.username');
                $smtpPass = get_option('wb_smtp_pass') ?: get_option('smtp_pass') ?: config('mail.mailers.smtp.password');
                $fromAddr = get_option('wb_smtp_from_address') ?: get_option('smtp_from_address') ?: config('mail.from.address') ?: ('no-reply@' . (request()->getHost() ?: 'webbuilder.id'));
                $fromName = get_option('wb_smtp_from_name') ?: get_option('smtp_from_name') ?: get_option('site_name') ?: config('mail.from.name') ?: 'Web Builder Indonesia';

                if (!empty($smtpHost) && !empty($smtpUser) && !empty($smtpPass)) {
                    config([
                        'mail.default' => 'smtp',
                        'mail.mailers.smtp.host' => $smtpHost,
                        'mail.mailers.smtp.port' => (int) ($smtpPort ?: 587),
                        'mail.mailers.smtp.encryption' => ($smtpEnc === 'none' || empty($smtpEnc)) ? null : $smtpEnc,
                        'mail.mailers.smtp.username' => $smtpUser,
                        'mail.mailers.smtp.password' => $smtpPass,
                        'mail.from.address' => $fromAddr,
                        'mail.from.name' => $fromName,
                    ]);
                }

                if ($isHtmlString || (is_string($content) && (str_contains($content, '<html') || str_contains($content, '<table') || str_contains($content, '<div')))) {
                    \Illuminate\Support\Facades\Mail::html($content, function ($message) use ($to, $subject, $fromAddr, $fromName) {
                        $message->to($to)
                            ->subject($subject)
                            ->from($fromAddr, $fromName);
                    });
                } elseif (is_string($content) && view()->exists($content)) {
                    \Illuminate\Support\Facades\Mail::send($content, $data, function ($message) use ($to, $subject, $fromAddr, $fromName) {
                        $message->to($to)
                            ->subject($subject)
                            ->from($fromAddr, $fromName);
                    });
                } else {
                    \Illuminate\Support\Facades\Mail::raw((string) $content, function ($message) use ($to, $subject, $fromAddr, $fromName) {
                        $message->to($to)
                            ->subject($subject)
                            ->from($fromAddr, $fromName);
                    });
                }

                return true;
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Send Mail Error: ' . $e->getMessage());
                return false;
            }
        };

        if ($defer && function_exists('defer')) {
            defer($sendCallback);
            return true;
        }

        return $sendCallback();
    }
}

if (!function_exists('mask_email')) {
    /**
     * Sensor / Masking alamat email untuk privasi dan keamanan (contoh: indogoit@gmail.com -> in****it@gmail.com)
     *
     * @param string|null $email
     * @return string
     */
    function mask_email($email)
    {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return (string) $email;
        }

        $parts = explode('@', $email);
        $name = $parts[0];
        $domain = $parts[1] ?? '';

        $len = strlen($name);
        if ($len <= 2) {
            $maskedName = substr($name, 0, 1) . '*';
        } elseif ($len <= 4) {
            $maskedName = substr($name, 0, 1) . str_repeat('*', $len - 2) . substr($name, -1);
        } else {
            $maskedName = substr($name, 0, 2) . str_repeat('*', max(3, $len - 4)) . substr($name, -2);
        }

        return $maskedName . '@' . $domain;
    }
}

if (!function_exists('get_master_ad')) {
    /**
     * Ambil 1 data banner iklan master acak berdasarkan kategori (Ultra-High Performance)
     *
     * @param string $category 'in_article', 'widget_calendar', atau 'all'
     * @return array|null
     */
    function get_master_ad($category = 'all')
    {
        if (!config('modules.multisite_enabled')) {
            return null;
        }

        $isBebasIklan = in_array(get_option('bebas_iklan', '0'), ['1', 1, 'true', true, 'Y', 'y'], true);
        if ($isBebasIklan) {
            return null;
        }

        // Abaikan iklan in_feed jika sedang berada di halaman Beranda (/)
        if ($category === 'in_feed' && (request()->is('/') || empty(trim(request()->path(), '/')))) {
            return null;
        }

        static $cachedAds = null;
        if ($cachedAds === null) {
            $adsRaw = get_option('master_ads', '[]');
            $adsList = is_array($adsRaw) ? $adsRaw : (is_object($adsRaw) ? (array) $adsRaw : json_decode($adsRaw, true));
            if (is_array($adsList) && !empty($adsList)) {
                $cachedAds = array_values(array_filter($adsList, function ($item) {
                    $itemArr = is_object($item) ? (array) $item : (is_array($item) ? $item : []);
                    $status = $itemArr['status'] ?? 0;
                    $isActive = in_array($status, [1, '1', true, 'true', 'active', 'on'], true);
                    return $isActive && !empty($itemArr['image']);
                }));
            } else {
                $cachedAds = [];
            }
        }

        if (empty($cachedAds)) {
            return null;
        }

        $filtered = array_values(array_filter($cachedAds, function ($item) use ($category) {
            $itemArr = is_object($item) ? (array) $item : (is_array($item) ? $item : []);
            $cat = $itemArr['category'] ?? 'in_article';
            if ($category === 'all' || $cat === 'all') {
                return true;
            }
            return $cat === $category;
        }));

        if (empty($filtered)) {
            return null;
        }

        $rawSelected = $filtered[array_rand($filtered)];
        $selected = is_object($rawSelected) ? (array) $rawSelected : (is_array($rawSelected) ? $rawSelected : []);
        if (!empty($selected['image']) && str_starts_with($selected['image'], '/media/')) {
            $selected['image'] = url($selected['image']);
        }

        return $selected;
    }
}

if (!function_exists('render_master_ad')) {
    /**
     * Render HTML banner iklan master acak berdasarkan kategori
     *
     * @param string $category 'in_article', 'in_feed', 'widget_calendar', atau 'all'
     * @param string $extraClass Class CSS tambahan
     * @return string
     */
    function render_master_ad($category = 'in_article', $extraClass = '')
    {
        $ad = get_master_ad($category);
        if (!$ad || is_main_domain()) {
            return '';
        }

        $adArr = is_object($ad) ? (array) $ad : (is_array($ad) ? $ad : []);
        $adTitle = htmlspecialchars($adArr['title'] ?? '');
        $badgeText = !empty($adTitle) ? $adTitle : 'Iklan';
        $adLink = !empty($adArr['link']) ? $adArr['link'] : '#';
        $adImage = $adArr['image'] ?? '';

        $wrapperStyle = match ($category) {
            'widget_calendar' => 'margin: 12px 0 0 0; padding-top: 10px; border-top: 1px solid var(--cal-border, #e2e8f0); text-align: center; max-width: 100%; clear: both;',
            'in_feed' => 'margin: 0px auto; text-align: center; max-width: 100%; clear: both; width: 100%;',
            default => 'margin: 12px auto; text-align: center; max-width: 100%; clear: both;',
        };
        return '
        <div class="tenant-global-ad-slot tenant-ad-' . e($category) . ' ' . e($extraClass) . '" style="' . $wrapperStyle . '">
            <div style="position: relative; display: inline-block; max-width: 100%; vertical-align: middle;">
                <a href="' . e($adLink) . '" target="_blank" rel="noopener noreferrer nofollow sponsored" style="display: block; max-width: 100%; text-decoration: none; position: relative;">
                    <img src="' . e($adImage) . '" alt="' . e($badgeText) . '" loading="lazy" decoding="async" style="max-width: 100%; height: auto; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: block; margin: 0 auto;">
                    <span style="position: absolute; top: 6px; right: 6px; background: rgba(0, 0, 0, 0.65); color: #ffffff; backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px); font-size: 9px; font-weight: 700; line-height: 1.2; padding: 3px 6px; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.5px; z-index: 2; pointer-events: none; border: 1px solid rgba(255, 255, 255, 0.25); font-family: system-ui, -apple-system, sans-serif; box-shadow: 0 1px 3px rgba(0,0,0,0.2);">' . e($badgeText) . '</span>
                </a>
            </div>
        </div>';
    }
}

if (!function_exists('render_feed_ad')) {
    /**
     * Render banner iklan master full-width setelah urutan item tertentu (default: setelah item ke-3)
     *
     * @param mixed $loop Objek $loop dari Blade @foreach
     * @param int $afterIndex Urutan item ke berapa (default: 3)
     * @param string $wrapperClass Class CSS pembungkus full-width
     * @return string
     */
    function render_feed_ad($loop, $afterIndex = 3, $wrapperClass = 'col-span-full sm:col-span-2 md:col-span-3 lg:col-span-4 col-12 w-full my-4')
    {
        if (!is_object($loop) || !isset($loop->iteration)) {
            return '';
        }

        // Tampilkan hanya setelah index/urutan ke-N yang ditentukan (default: ke-3)
        if ($loop->iteration === (int) $afterIndex) {
            $adHtml = render_master_ad('in_feed');
            if (!empty($adHtml)) {
                return '<div class="' . e($wrapperClass) . '" style="grid-column: 1 / -1; width: 100%;">' . $adHtml . '</div>';
            }
        }

        return '';
    }
}

if (!function_exists('timeiso')) {
    /**
     * Mengubah tanggal/waktu ke format ISO-8601 string (W3C Datetime untuk Sitemap / Schema)
     *
     * @param mixed $date
     * @return string
     */
    function timeiso($date = null)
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
}

if (!function_exists('add_to_sitemap')) {
    /**
     * Menambahkan URL kustom ke sitemap generator (misal dipanggil di modules.blade.php template)
     *
     * Contoh penggunaan di modules.blade.php:
     * add_to_sitemap([
     *     'loc'      => 'https://domain.com/halaman-khusus', // atau cukup '/halaman-khusus'
     *     'priority' => '0.80',                         // opsional (default: 0.80)
     *     'lastmod'  => '2026-08-20 20:12:00',           // opsional (tanggal string/Carbon/now(), otomatis dikonversi ke ISO oleh sitemap generator)
     * ]);
     *
     * @param array $data Array asosiatif single item atau list of array items
     * @return array
     */
    function add_to_sitemap($data)
    {
        if (empty($data) || !is_array($data)) {
            return config('modules.custom_sitemaps', []);
        }

        $isList = array_is_list($data);
        $items = $isList ? $data : [$data];

        $currentSitemaps = config('modules.custom_sitemaps', []);

        foreach ($items as $item) {
            if (!is_array($item) || empty($item['loc'])) {
                continue;
            }

            $loc = trim($item['loc']);
            $priority = isset($item['priority']) ? (string) $item['priority'] : '0.80';
            $lastmod = $item['lastmod'] ?? null;

            // Cek duplikasi berdasarkan loc
            $exists = false;
            foreach ($currentSitemaps as $key => $existing) {
                if ($existing['loc'] === $loc) {
                    $currentSitemaps[$key] = [
                        'loc' => $loc,
                        'priority' => $priority,
                        'lastmod' => $lastmod,
                    ];
                    $exists = true;
                    break;
                }
            }

            if (!$exists) {
                $currentSitemaps[] = [
                    'loc' => $loc,
                    'priority' => $priority,
                    'lastmod' => $lastmod,
                ];
            }
        }

        config(['modules.custom_sitemaps' => $currentSitemaps]);
        return $currentSitemaps;
    }
}

if (!function_exists('get_custom_sitemaps')) {
    /**
     * Mengambil daftar URL kustom sitemap yang telah didaftarkan
     *
     * @return array
     */
    function get_custom_sitemaps()
    {
        return config('modules.custom_sitemaps', []);
    }
}

if (!function_exists('get_master_tenant_notice')) {
    /**
     * Mengambil data popup pengumuman master tenant
     *
     * @return array|null
     */
    function get_master_tenant_notice()
    {
        if (!config('modules.multisite_enabled')) {
            return null;
        }

        $raw = get_option('master_tenant_notice');
        if (empty($raw)) {
            $raw = \Illuminate\Support\Facades\Cache::rememberForever(
                "tenant:master:notice",
                function () {
                    if (class_exists(\Leazycms\Web\Models\Option::class)) {
                        return \Leazycms\Web\Models\Option::withoutGlobalScope('tenant')
                            ->whereNull('tenant_id')
                            ->where('name', 'master_tenant_notice')
                            ->value('value');
                    }
                    return null;
                }
            );
        }

        if (empty($raw)) {
            return null;
        }

        $notice = is_array($raw) ? $raw : json_decode($raw, true);
        if (!is_array($notice) || empty($notice['enabled'])) {
            return null;
        }

        // Jika target dispesifikasikan ke tenant tertentu
        if (!empty($notice['target']) && $notice['target'] === 'selected') {
            $targetTenants = (array) ($notice['target_tenants'] ?? []);
            $currentTenantId = (app()->has('tenant') && function_exists('tenant') && tenant()) ? tenant()->id : null;
            if (!$currentTenantId || !in_array($currentTenantId, $targetTenants)) {
                return null;
            }
        }

        return $notice;
    }
}

if (!function_exists('generate_post_title_id')) {
    /**
     * Generate unique post title / registration ID (e.g. PPDB-02102026-A8K2)
     * Format: [KODE MODUL]-ddmmyyyy-[4 karakter acak]
     *
     * @param string $module Module name
     * @param mixed $options Boolean, string prefix, or array config
     * @return string
     */
    function generate_post_title_id(string $module, $options = []): string
    {
        $prefix = null;
        $separator = '-';
        $dateFormat = 'dmY';
        $randomLength = 4;

        if (is_string($options) && !empty($options) && $options !== '1' && $options !== 'true') {
            $prefix = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $options));
        } elseif (is_array($options)) {
            $prefix = !empty($options['prefix']) ? strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', (string) $options['prefix'])) : null;
            $separator = $options['separator'] ?? '-';
            $dateFormat = $options['format'] ?? 'dmY';
            $randomLength = (int) ($options['length'] ?? 4);
            if ($randomLength < 3)
                $randomLength = 4;
        }

        if (empty($prefix)) {
            $prefix = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $module));
        }

        $dateStr = now()->format($dateFormat);

        do {
            // Karakter alfanumerik kapital & angka jelas (hindari O, 0, I, 1 yang ambigu)
            $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
            $randomStr = '';
            for ($i = 0; $i < $randomLength; $i++) {
                $randomStr .= $chars[random_int(0, strlen($chars) - 1)];
            }

            $candidate = $prefix . $separator . $dateStr . $separator . $randomStr;

            $query = \Leazycms\Web\Models\Post::onType($module)->where('title', $candidate);
            if (config('modules.multisite_enabled') && function_exists('tenant') && tenant()) {
                $t = tenant();
                $tId = $t?->id ?? (is_array($t) ? ($t['id'] ?? null) : null);
                if ($tId) {
                    $query->where('tenant_id', (int) $tId);
                }
            }
            $exists = $query->exists();
        } while ($exists);

        return $candidate;
    }
}

if (!function_exists('custom_field_text')) {
    /**
     * Ubah isi custom_field menjadi teks biasa yang enak dibaca, sesuai jenis fieldnya.
     * Dipakai hasil pelacak dan cetakan PDF. Hasilnya belum di-escape.
     */
    function custom_field_text($value, array $meta = []): string
    {
        if (is_array($value)) {
            $items = array_map(fn($item) => custom_field_text($item, $meta), array_filter($value, 'is_scalar'));
            return implode(', ', array_filter($items, 'strlen'));
        }
        $text = is_bool($value) ? ($value ? 'true' : 'false') : trim(is_scalar($value) ? (string) $value : '');
        if ($text === '') {
            return '';
        }

        switch (is_string($meta['type'] ?? null) ? $meta['type'] : 'text') {
            case 'rich-text':
                $text = strip_tags(preg_replace('/<br\s*\/?>|<\/(p|div|li|h[1-6]|tr)>/i', "\n", $text));
                return trim(preg_replace("/\n\s*\n+/", "\n", html_entity_decode($text, ENT_QUOTES, 'UTF-8')));
            case 'toggle':
                $on = $meta['on'] ?? $meta['data_on'] ?? $meta['on_label'] ?? 'Ya';
                $off = $meta['off'] ?? $meta['data_off'] ?? $meta['off_label'] ?? 'Tidak';
                return (string) (in_array(strtolower($text), ['true', '1', 'on', 'yes', strtolower((string) $on)], true) ? $on : $off);
            case 'currency':
                $digits = preg_replace('/[^0-9]/', '', $text);
                return $digits === '' ? $text : 'Rp ' . number_format((float) $digits, 0, ',', '.');
            case 'date':
            case 'date-selector':
            case 'datetime':
                try {
                    return \Carbon\Carbon::parse($text)->translatedFormat($meta['type'] === 'datetime' ? 'd F Y, H:i' : 'd F Y');
                } catch (\Throwable $e) {
                    return $text;
                }
            default:
                return $text;
        }
    }
}

if (!function_exists('whatsapp_url')) {
    /**
     * Alamat chat WhatsApp untuk sebuah nomor, atau null bila bukan nomor WhatsApp yang dikenali.
     * Nomor harus diawali 08 atau 628; spasi, tanda hubung, titik, kurung, dan + di depan diabaikan.
     */
    function whatsapp_url($nomor): ?string
    {
        $nomor = is_scalar($nomor) ? preg_replace('/^\+|[\s().-]/', '', trim((string) $nomor)) : '';

        return preg_match('/^(?:0|62)(8\d{7,12})$/D', $nomor, $m) ? 'https://wa.me/62' . $m[1] : null;
    }
}

if (!function_exists('mime_type_string')) {
    /**
     * Samakan opsi 'mime_type' / 'accept' field modul menjadi teks dipisah koma.
     * Template boleh menulisnya sebagai teks ('image/png,application/pdf') atau array.
     */
    function mime_type_string($mime): ?string
    {
        $list = is_string($mime) ? explode(',', $mime) : (array) $mime;
        $list = array_filter(array_map(fn($m) => trim((string) $m), $list));

        return $list ? implode(',', $list) : null;
    }
}

if (!function_exists('public_form_signature')) {
    /**
     * Tanda tangan HMAC untuk konfigurasi form / tracker publik yang dirender template.
     *
     * Terikat pada jenis, modul, dan tenant: modul yang tidak pernah dipasangi form oleh
     * template tidak punya tanda tangan, dan tanda tangan dari satu tenant tidak berlaku
     * di tenant lain. serialize() dipakai agar batas antar nilai tidak bisa digeser.
     *
     * @param string $kind 'form' atau 'track'
     * @param string $module Nama modul
     * @param array $config Nilai konfigurasi, urutannya harus sama saat dirender dan diperiksa
     */
    function public_form_signature(string $kind, string $module, array $config): string
    {
        $tenant = config('modules.multisite_enabled') && function_exists('tenant') ? tenant() : null;
        $tenantId = $tenant?->id ?? (is_array($tenant) ? ($tenant['id'] ?? null) : null);
        $values = array_map(fn($v) => trim((string) $v), array_values($config));

        return hash_hmac('sha256', serialize([$kind, $module, (string) $tenantId, $values]), (string) config('app.key'));
    }
}

if (!function_exists('post_form_url')) {
    function post_form_url(string $module): string
    {
        return url('form-submit/' . $module);
    }
}

if (!function_exists('post_form')) {
    /**
     * Generate HTML form for creating/inserting posts in a module with data_field support
     *
     * @param string $module Module name (e.g. 'ppdb', 'buku-tamu', 'guru', etc.)
     * @param array $options Configuration options (title_as_id, fields, title, title_field, status, redirect, submit_text, ajax, class, etc.)
     *                       - ajax                : kirim tanpa memuat ulang halaman (bawaan true). Isi false untuk kiriman biasa.
     *                                               Tanpa JavaScript, form tetap terkirim sebagai kiriman biasa
     *                       - submit_loading_text : teks tombol selama proses (bawaan 'Mengirim...')
     *                       - submit_success_text : teks tombol sesaat setelah berhasil (bawaan 'Terkirim')
     * @return \Illuminate\Contracts\View\View|string|null
     */
    function post_form(string $module, array $options = [])
    {
        $mod = get_module($module);
        if (!$mod) {
            return null;
        }

        if (config('modules.multisite_enabled') && function_exists('disallow_modules') && disallow_modules($module)) {
            return null;
        }

        $action = $options['action'] ?? post_form_url($module);
        $titleAsId = !empty($options['title_as_id']) ? $options['title_as_id'] : ($mod->form->title_as_id ?? false);

        $fields = $options['fields'] ?? null;
        if (empty($fields) && $mod) {
            $fields = [];

            // Standard Title field: hanya disertakan jika title_as_id tidak diaktifkan
            if (!$titleAsId) {
                $titleLabel = $mod->datatable->data_title ?? 'Judul';
                $fields[] = [
                    $titleLabel,
                    [
                        'type' => 'title',
                        'name' => 'title',
                        'required' => true,
                        'placeholder' => 'Masukkan ' . strtolower($titleLabel),
                    ]
                ];
            }

            // Category field if module has category enabled
            if (!empty($mod->form->category)) {
                $categoryLabel = $options['category_label']
                    ?? $options['category_title']
                    ?? $options['kategori_label']
                    ?? $options['kategori_title']
                    ?? (is_string($options['category'] ?? null) ? $options['category'] : null)
                    ?? ($options['category']['label'] ?? null)
                    ?? ($options['kategori']['label'] ?? null)
                    ?? ($mod->form->category_label ?? null)
                    ?? ($mod->datatable->data_category ?? null)
                    ?? 'Kategori';

                $categoryRequired = isset($options['category_required'])
                    ? (bool) $options['category_required']
                    : (isset($options['category']['required'])
                        ? (bool) $options['category']['required']
                        : false);

                $categoryPlaceholder = $options['category_placeholder']
                    ?? ($options['category']['placeholder'] ?? ('-- Pilih ' . $categoryLabel . ' --'));

                $categories = \Leazycms\Web\Models\Category::whereType($module)->get()->pluck('name', 'id')->toArray();
                if (!empty($categories)) {
                    $fields[] = [
                        $categoryLabel,
                        [
                            'type' => 'category',
                            'name' => 'category_id',
                            'required' => $categoryRequired,
                            'options' => $categories,
                            'placeholder' => $categoryPlaceholder
                        ]
                    ];
                }
            }

            // Thumbnail / Media if enabled
            if (!empty($mod->form->thumbnail)) {
                $mediaLabel = $options['media_label']
                    ?? $options['media_title']
                    ?? $options['thumbnail_label']
                    ?? $options['thumbnail_title']
                    ?? $options['foto_label']
                    ?? (is_string($options['media'] ?? null) ? $options['media'] : null)
                    ?? ($options['media']['label'] ?? null)
                    ?? ($options['thumbnail']['label'] ?? null)
                    ?? ($mod->form->thumbnail_label ?? null)
                    ?? ($mod->form->media_label ?? null)
                    ?? ($mod->datatable->data_media ?? null)
                    ?? ($mod->datatable->data_thumbnail ?? null)
                    ?? 'Foto / Media';

                $mediaRequired = isset($options['media_required'])
                    ? (bool) $options['media_required']
                    : (isset($options['media']['required'])
                        ? (bool) $options['media']['required']
                        : false);

                $mediaHelper = $options['media_helper']
                    ?? ($options['media']['helper'] ?? 'Format: JPG, PNG, WEBP');

                $mediaAccept = $options['media_accept']
                    ?? ($options['media']['accept'] ?? 'image/*');

                $fields[] = [
                    $mediaLabel,
                    [
                        'type' => 'media',
                        'name' => 'media',
                        'required' => $mediaRequired,
                        'accept' => $mediaAccept,
                        'helper' => $mediaHelper
                    ]
                ];
            }

            // Description if enabled
            if (!empty($mod->form->description)) {
                $fields[] = [
                    'Deskripsi Singkat',
                    [
                        'type' => 'description',
                        'name' => 'description',
                        'required' => false,
                    ]
                ];
            }

            // Custom fields from module definition
            if (!empty($mod->form->custom_field)) {
                $exceptList = (array) ($options['except'] ?? $options['exclude'] ?? []);
                $exceptKeys = array_map(fn($k) => _us($k), $exceptList);

                foreach ($mod->form->custom_field as $cf) {
                    $label = $cf[0] ?? '';
                    $meta = $cf[1] ?? [];
                    if (is_object($meta))
                        $meta = (array) $meta;

                    // Pengecualian field admin-only atau public=false
                    if (isset($meta['public']) && $meta['public'] === false) {
                        continue;
                    }
                    if (!empty($meta['admin_only']) || !empty($meta['hide_public'])) {
                        continue;
                    }

                    $cfKey = _us($meta['key'] ?? $label);
                    $isExcluded = false;
                    foreach ($exceptKeys as $ex) {
                        if ($cfKey === $ex || \Illuminate\Support\Str::is($ex, $cfKey) || \Illuminate\Support\Str::contains($cfKey, $ex)) {
                            $isExcluded = true;
                            break;
                        }
                    }
                    if ($isExcluded) {
                        continue;
                    }

                    $fields[] = $cf;
                }
            }

            // Content / Editor if enabled
            if (!empty($mod->form->editor)) {
                $fields[] = [
                    'Isi / Keterangan',
                    [
                        'type' => 'content',
                        'name' => 'content',
                        'required' => false,
                    ]
                ];
            }
        }

        // Jika title_as_id aktif dan fields diberikan secara manual, filter out field title
        if ($titleAsId && !empty($fields)) {
            $fields = array_values(array_filter($fields, function ($f) {
                $meta = $f[1] ?? [];
                if (is_array($meta)) {
                    if (($meta['type'] ?? '') === 'title' || ($meta['name'] ?? '') === 'title') {
                        return false;
                    }
                } elseif (is_string($meta) && $meta === 'title') {
                    return false;
                }
                return true;
            }));
        }

        // Jika label media dikustomisasi dan fields diberikan secara manual, sesuaikan labelnya
        if (!empty($fields)) {
            $customMediaLabel = $options['media_label']
                ?? $options['media_title']
                ?? $options['thumbnail_label']
                ?? $options['thumbnail_title']
                ?? $options['foto_label']
                ?? (is_string($options['media'] ?? null) ? $options['media'] : null)
                ?? ($options['media']['label'] ?? null)
                ?? ($options['thumbnail']['label'] ?? null);

            if ($customMediaLabel) {
                foreach ($fields as &$f) {
                    $meta = $f[1] ?? [];
                    if (is_array($meta) && (($meta['type'] ?? '') === 'media' || ($meta['name'] ?? '') === 'media')) {
                        $f[0] = $customMediaLabel;
                    }
                }
                unset($f);
            }

            $customCategoryLabel = $options['category_label']
                ?? $options['category_title']
                ?? $options['kategori_label']
                ?? $options['kategori_title']
                ?? (is_string($options['category'] ?? null) ? $options['category'] : null)
                ?? ($options['category']['label'] ?? null)
                ?? ($options['kategori']['label'] ?? null);

            if ($customCategoryLabel) {
                foreach ($fields as &$f) {
                    $meta = $f[1] ?? [];
                    if (is_array($meta) && (($meta['type'] ?? '') === 'category' || ($meta['name'] ?? '') === 'category_id' || ($meta['type'] ?? '') === 'category_id')) {
                        $f[0] = $customCategoryLabel;
                    }
                }
                unset($f);
            }
        }

        $hasCaptcha = isset($options['captcha'])
            ? !empty($options['captcha'])
            : (!empty($mod->form->captcha));

        $captchaLabel = $options['captcha_label']
            ?? $options['captcha_title']
            ?? (is_array($options['captcha'] ?? null) ? ($options['captcha']['label'] ?? $options['captcha']['title'] ?? null) : null)
            ?? (is_string($options['captcha'] ?? null) ? $options['captcha'] : null)
            ?? 'Kode Keamanan';

        $captchaPlaceholder = $options['captcha_placeholder']
            ?? (is_array($options['captcha'] ?? null) ? ($options['captcha']['placeholder'] ?? null) : null)
            ?? 'Ketik 5 digit kode di atas';

        $data = [
            'module' => $module,
            'mod' => $mod,
            'action' => $action,
            'fields' => $fields ?? [],
            'options' => $options,
            'title_as_id' => $titleAsId,
            'status' => $options['status'] ?? 'publish',
            'title_field' => $options['title_field'] ?? null,
            'redirect' => $options['redirect'] ?? null,
            'success_message' => $options['success_message'] ?? 'Data berhasil disimpan.',
            'submit_text' => $options['submit_text'] ?? 'Kirim',
            'submit_class' => $options['submit_class'] ?? '',
            'form_class' => $options['class'] ?? '',
            'form_id' => $options['id'] ?? ('lz-form-' . $module . '-' . uniqid()),
            'ajax' => $options['ajax'] ?? true,
            'has_captcha' => $hasCaptcha,
            'captcha_label' => $captchaLabel,
            'captcha_placeholder' => $captchaPlaceholder,
        ];

        return \Illuminate\Support\Facades\View::make('cms::layouts.form_generator', $data);
    }
}

if (!function_exists('form_generator')) {
    /**
     * Alias for post_form()
     */
    function form_generator(string $module, array $options = [])
    {
        return post_form($module, $options);
    }
}

if (!function_exists('post_form_open')) {
    /**
     * Open a manual HTML form for inserting posts
     */
    function post_form_open(string $module, array $options = []): string
    {
        $mod = get_module($module);
        if (!$mod) {
            return '';
        }

        if (config('modules.multisite_enabled') && function_exists('disallow_modules') && disallow_modules($module)) {
            return '';
        }

        $action = $options['action'] ?? post_form_url($module);
        $method = $options['method'] ?? 'POST';
        $class = $options['class'] ?? '';
        $id = $options['id'] ?? ('form-' . $module);
        $enctype = 'multipart/form-data';
        $csrf = csrf_field();
        $status = $options['status'] ?? 'publish';
        $redirect = $options['redirect'] ?? '';
        $titleField = $options['title_field'] ?? '';
        $titleAsId = !empty($options['title_as_id']) ? $options['title_as_id'] : ($mod->form->title_as_id ?? false);
        $titleAsIdStr = is_array($titleAsId) ? json_encode($titleAsId) : ($titleAsId === true ? '1' : (string) ($titleAsId ?: ''));
        $successMsg = $options['success_message'] ?? 'Data berhasil disimpan.';
        $exceptList = (array) ($options['except'] ?? $options['exclude'] ?? []);
        $exceptKeys = array_map(fn($k) => _us($k), $exceptList);
        $exceptString = implode(',', $exceptKeys);
        $hasCaptcha = isset($options['captcha'])
            ? !empty($options['captcha'])
            : (!empty($mod->form->captcha));
        $captchaStr = $hasCaptcha ? '1' : '0';

        // Signature untuk proteksi status, redirect, title_as_id, captcha, dan field pengecualian dari manipulasi
        $sig = public_form_signature('form', $module, [$status, $titleField, $redirect, $exceptString, $titleAsIdStr, $captchaStr]);

        $safeAction = htmlspecialchars($action, ENT_QUOTES, 'UTF-8');
        $safeClass = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');
        $safeId = htmlspecialchars($id, ENT_QUOTES, 'UTF-8');
        $safeStatus = htmlspecialchars($status, ENT_QUOTES, 'UTF-8');
        $safeRedirect = htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8');
        $safeTitleField = htmlspecialchars($titleField, ENT_QUOTES, 'UTF-8');
        $safeTitleAsId = htmlspecialchars($titleAsIdStr, ENT_QUOTES, 'UTF-8');
        $safeSuccessMsg = htmlspecialchars($successMsg, ENT_QUOTES, 'UTF-8');
        $safeExcept = htmlspecialchars($exceptString, ENT_QUOTES, 'UTF-8');

        $html = "<form action=\"{$safeAction}\" method=\"{$method}\" enctype=\"{$enctype}\" class=\"{$safeClass}\" id=\"{$safeId}\">";
        $html .= $csrf;
        $html .= "<div style=\"display:none !important; opacity:0; position:absolute; left:-9999px;\" aria-hidden=\"true\"><input type=\"text\" name=\"_lz_hp\" value=\"\" tabindex=\"-1\" autocomplete=\"off\"></div>";
        $html .= "<input type=\"hidden\" name=\"_lz_sig\" value=\"{$sig}\">";
        $html .= "<input type=\"hidden\" name=\"_lz_ts\" value=\"" . time() . "\">";
        $html .= "<input type=\"hidden\" name=\"_status\" value=\"{$safeStatus}\">";
        if ($exceptString) {
            $html .= "<input type=\"hidden\" name=\"_except\" value=\"{$safeExcept}\">";
        }
        if ($redirect) {
            $html .= "<input type=\"hidden\" name=\"_redirect\" value=\"{$safeRedirect}\">";
        }
        if ($titleField) {
            $html .= "<input type=\"hidden\" name=\"_title_field\" value=\"{$safeTitleField}\">";
        }
        if (!empty($titleAsIdStr)) {
            $html .= "<input type=\"hidden\" name=\"_title_as_id\" value=\"{$safeTitleAsId}\">";
        }
        if ($hasCaptcha) {
            $html .= "<input type=\"hidden\" name=\"_captcha\" value=\"1\">";
        }
        $html .= "<input type=\"hidden\" name=\"_success_message\" value=\"{$safeSuccessMsg}\">";

        return $html;
    }
}

if (!function_exists('post_form_close')) {
    /**
     * Close a manual HTML form
     */
    function post_form_close(): string
    {
        return "</form>";
    }
}

if (!function_exists('post_track_url')) {
    /**
     * Get tracking submission URL
     */
    function post_track_url(string $module): string
    {
        return url('lz-track/' . $module);
    }
}

if (!function_exists('post_tracker')) {
    /**
     * Generate HTML search/tracking widget for public data lookup (by NIK, NIP, NISN, dll)
     *
     * Opsi yang menentukan hasil (ditandatangani, tidak bisa diubah pengunjung):
     * - field / by     : kolom custom_field yang dicari, selain judul
     * - status_field   : custom_field yang ditampilkan sebagai status, mis. 'Status Pengaduan'. Beri field itu
     *                    'admin_only' => true di modul supaya pengirim form tidak bisa mengisinya sendiri
     * - show_fields    : daftar custom_field lain yang ikut ditampilkan, urut sesuai daftar,
     *                    mis. ['Jenis Pelanggaran', 'Catatan Petugas']. Tanpa ini tidak ada isian yang tampil
     * - include_draft  : true agar kiriman berstatus draft juga bisa dilacak
     * - print          : true untuk menampilkan tombol Unduh PDF, isinya sama dengan hasil di layar
     *
     * @param string $module Module name
     * @param array $options Configuration options
     * @return \Illuminate\Contracts\View\View|null
     */
    function post_tracker(string $module, array $options = [])
    {
        $mod = get_module($module);
        if (!$mod) {
            return null;
        }

        if (config('modules.multisite_enabled') && function_exists('disallow_modules') && disallow_modules($module)) {
            return null;
        }

        $action = $options['action'] ?? post_track_url($module);

        $data = [
            'module' => $module,
            'mod' => $mod,
            'action' => $action,
            'options' => $options,
            'title' => $options['title'] ?? ('Tracking & Cek Status ' . ($mod->title ?? ucfirst($module))),
            'description' => $options['description'] ?? 'Masukkan nomor identitas (NIK / NIP / NISN / No. Pendaftaran) untuk melakukan pengecekan data.',
            'field' => $options['field'] ?? ($options['by'] ?? null),
            'field_label' => $options['field_label'] ?? 'Nomor Identitas (NIK / NIP / NISN / No. Pendaftaran)',
            'placeholder' => $options['placeholder'] ?? 'Contoh: 3201xxxxxxxxxxxx',
            'submit_text' => $options['submit_text'] ?? 'Cek Status',
            'ajax' => $options['ajax'] ?? true,
            'show_fields' => $options['show_fields'] ?? [],
            'status_field' => _us($options['status_field'] ?? ''),
            'include_draft' => !empty($options['include_draft']),
            'print' => !empty($options['print']),
            'class' => $options['class'] ?? '',
            'tracker_id' => $options['id'] ?? ('lz-tracker-' . $module . '-' . uniqid()),
        ];

        return \Illuminate\Support\Facades\View::make('cms::layouts.data_tracker', $data);
    }
}

if (!function_exists('data_tracker')) {
    /**
     * Alias for post_tracker()
     */
    function data_tracker(string $module, array $options = [])
    {
        return post_tracker($module, $options);
    }
}

if (!function_exists('track_post')) {
    /**
     * Direct query helper to find post by custom_field or title for tracking
     *
     * @param string $module
     * @param string|array $fields
     * @param string $keyword
     * @return \Leazycms\Web\Models\Post|null
     */
    function track_post(string $module, $fields, string $keyword)
    {
        $keyword = trim((string) $keyword);
        $keyword = str_replace("\0", '', $keyword);
        $keyword = mb_substr(strip_tags($keyword), 0, 100);

        if (empty($keyword)) {
            return null;
        }

        $searchFields = is_array($fields) ? $fields : explode(',', (string) $fields);
        // SQLi Prevention: whitelist hanya alfanumerik dan underscore
        $searchFields = array_unique(array_filter(array_map(function ($f) {
            return preg_replace('/[^a-zA-Z0-9_]/', '', (string) $f);
        }, $searchFields)));

        $query = \Leazycms\Web\Models\Post::onType($module)->published();
        if (config('modules.multisite_enabled') && function_exists('tenant') && tenant()) {
            $t = tenant();
            $tId = $t?->id ?? (is_array($t) ? ($t['id'] ?? null) : null);
            if ($tId) {
                $query->where('tenant_id', (int) $tId);
            }
        }

        $query->where(function ($q) use ($searchFields, $keyword) {
            foreach ($searchFields as $sf) {
                if (!empty($sf)) {
                    $q->orWhere('data_field->' . $sf, $keyword);
                }
            }
            $q->orWhere('title', $keyword);
        });

        return $query->latest()->first();
    }
}

if (!function_exists('media_tag')) {
    function media_tag($file)
    {
        if (empty($file)) {
            return md5(0);
        }
        $fileName = basename((string) $file);
        if (empty($fileName)) {
            return md5(0);
        }
        if (function_exists('media')) {
            $m = media($fileName);
            $data = $m ? $m->getData() : null;
            $size = 0;
            if ($data && isset($data->file_size) && $data->file_size !== null) {
                $size = (int) $data->file_size;
            }
            if ($size <= 0 && $m) {
                $m->size();
                $data = $m->getData();
                $size = (int) ($data->file_size ?? 0);
            }
            if ($size > 0) {
                return md5($size);
            }
        }
        return md5(0);
    }
}

if (!function_exists('format_indo_date')) {
    /**
     * Format tanggal ke dalam format bahasa Indonesia (e.g. 25 Oktober 2026 atau Senin, 25 Oktober 2026).
     *
     * @param string|\DateTimeInterface|null $date
     * @param bool $withDay
     * @return string
     */
    function format_indo_date($date, $withDay = false)
    {
        if (empty($date)) {
            return '';
        }
        try {
            $dt = $date instanceof \DateTimeInterface ? $date : new \DateTime((string) $date);
            $days = [
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
                7 => 'Minggu'
            ];
            $months = [
                1 => 'Januari',
                2 => 'Februari',
                3 => 'Maret',
                4 => 'April',
                5 => 'Mei',
                6 => 'Juni',
                7 => 'Juli',
                8 => 'Agustus',
                9 => 'September',
                10 => 'Oktober',
                11 => 'November',
                12 => 'Desember'
            ];
            $dayName = $days[(int) $dt->format('N')] ?? '';
            $dayNum = $dt->format('d');
            $monthName = $months[(int) $dt->format('n')] ?? $dt->format('m');
            $year = $dt->format('Y');

            if ($withDay && $dayName) {
                return "{$dayName}, {$dayNum} {$monthName} {$year}";
            }
            return "{$dayNum} {$monthName} {$year}";
        } catch (\Throwable $e) {
            return (string) $date;
        }
    }
}

if (!function_exists('get_date_selector_options')) {
    /**
     * Dapatkan daftar opsi tanggal untuk custom field date-selector.
     *
     * @param array|object $meta
     * @param array|string|null $currentVal
     * @return array
     */
    function get_date_selector_options($meta, $currentVal = null)
    {
        $meta = is_array($meta) ? $meta : (is_object($meta) ? (array) $meta : []);
        $rawDates = $meta['dates'] ?? $meta['options'] ?? $meta['data'] ?? $meta['values'] ?? [];
        $withDay = !empty($meta['with_day'] ?? $meta['show_day'] ?? false);
        $options = [];

        if (is_string($rawDates) && strlen(trim($rawDates)) > 0) {
            $rawDates = array_map('trim', explode(',', $rawDates));
        }

        if (is_array($rawDates) && !empty($rawDates)) {
            $isAssoc = array_keys($rawDates) !== range(0, count($rawDates) - 1);
            foreach ($rawDates as $k => $v) {
                if (is_array($v) || is_object($v)) {
                    $item = (array) $v;
                    $val = $item['value'] ?? $item['date'] ?? $k;
                    $label = $item['label'] ?? $item['text'] ?? $item['name'] ?? null;
                    if (!$label) {
                        $label = format_indo_date($val, $withDay);
                    }
                    $options[(string) $val] = (string) $label;
                } elseif ($isAssoc) {
                    $options[(string) $k] = (string) $v;
                } else {
                    $val = (string) $v;
                    $label = format_indo_date($val, $withDay);
                    $options[$val] = $label ?: $val;
                }
            }
        } elseif (!empty($meta['start_date']) || !empty($meta['from'])) {
            $startDate = $meta['start_date'] ?? $meta['from'];
            $endDate = $meta['end_date'] ?? $meta['to'] ?? $startDate;
            try {
                $start = new \DateTime($startDate);
                $end = new \DateTime($endDate);
                $end->modify('+1 day');
                $period = new \DatePeriod($start, new \DateInterval('P1D'), $end);

                $allowedDays = $meta['days'] ?? $meta['days_of_week'] ?? null;
                if (is_string($allowedDays)) {
                    $allowedDays = array_map('trim', explode(',', $allowedDays));
                }
                if (is_array($allowedDays)) {
                    $allowedDays = array_map(function ($d) {
                        return strtolower(trim((string) $d));
                    }, $allowedDays);
                }

                $dayMap = [
                    1 => ['senin', 'monday', '1'],
                    2 => ['selasa', 'tuesday', '2'],
                    3 => ['rabu', 'wednesday', '3'],
                    4 => ['kamis', 'thursday', '4'],
                    5 => ['jumat', "jum'at", 'friday', '5'],
                    6 => ['sabtu', 'saturday', '6'],
                    7 => ['minggu', 'ahad', 'sunday', '7'],
                ];

                foreach ($period as $dt) {
                    if (!empty($allowedDays)) {
                        $n = (int) $dt->format('N');
                        $dayAliases = $dayMap[$n] ?? [];
                        $matches = false;
                        foreach ($dayAliases as $alias) {
                            if (in_array($alias, $allowedDays, true)) {
                                $matches = true;
                                break;
                            }
                        }
                        if (!$matches) {
                            continue;
                        }
                    }
                    $val = $dt->format('Y-m-d');
                    $options[$val] = format_indo_date($dt, $withDay);
                }
            } catch (\Throwable $e) {
                // Ignore invalid date inputs
            }
        } else {
            // Jika tanggal bebas (tidak ada 'dates' atau 'start_date' yang ditentukan)
            // Buat opsi tanggal dinamis (rolling dates) dari Hari Ini s/d n hari ke depan (default 30 hari)
            $autoDates = $meta['auto_dates'] ?? true;
            if ($autoDates) {
                $daysAhead = isset($meta['days_ahead']) ? (int) $meta['days_ahead'] : 30;
                $daysBehind = isset($meta['days_behind']) ? (int) $meta['days_behind'] : 0;
                $daysBehind = max(0, $daysBehind);
                $daysAhead = max(1, $daysAhead);

                try {
                    $today = new \DateTime('today');
                    $start = $daysBehind > 0 ? (clone $today)->modify("-{$daysBehind} days") : clone $today;
                    $end = (clone $today)->modify("+{$daysAhead} days");
                    $end->modify('+1 day');
                    $period = new \DatePeriod($start, new \DateInterval('P1D'), $end);

                    $todayStr = $today->format('Y-m-d');
                    $tomorrowStr = (clone $today)->modify('+1 day')->format('Y-m-d');
                    $yesterdayStr = (clone $today)->modify('-1 day')->format('Y-m-d');

                    foreach ($period as $dt) {
                        $val = $dt->format('Y-m-d');
                        $baseLabel = format_indo_date($dt, true);
                        if ($val === $todayStr) {
                            $label = "Hari Ini ({$baseLabel})";
                        } elseif ($val === $tomorrowStr) {
                            $label = "Besok ({$baseLabel})";
                        } elseif ($val === $yesterdayStr) {
                            $label = "Kemarin ({$baseLabel})";
                        } else {
                            $label = $baseLabel;
                        }
                        $options[$val] = $label;
                    }
                } catch (\Throwable $e) {
                    // Ignore
                }
            }
        }

        if (!empty($currentVal)) {
            if (is_string($currentVal) && str_starts_with(trim($currentVal), '[') && str_ends_with(trim($currentVal), ']')) {
                $decoded = json_decode($currentVal, true);
                $vals = is_array($decoded) ? $decoded : [$currentVal];
            } elseif (is_array($currentVal)) {
                $vals = $currentVal;
            } else {
                $vals = [$currentVal];
            }

            foreach ($vals as $cVal) {
                if (is_string($cVal) || is_numeric($cVal)) {
                    $cValStr = trim((string) $cVal);
                    if ($cValStr !== '' && !isset($options[$cValStr])) {
                        $options[$cValStr] = format_indo_date($cValStr, $withDay) ?: $cValStr;
                    }
                }
            }
        }

        return $options;
    }
}



