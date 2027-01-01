<?php
namespace Leazycms\Web\Http\Controllers\Auth;
use Leazycms\Web\Http\Controllers\UserController;
use Leazycms\Web\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Leazycms\Web\Models\OneTimeToken;
use Leazycms\Web\Support\LoginGuard;
use Leazycms\Web\Support\LoginTheme;
use Leazycms\Web\Support\LogoMaker;
use Leazycms\Web\Support\LogSensor;
use Leazycms\Web\Support\SingleDevice;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;

class LoginController extends Controller
{
    public function loginByToken(Request $request, string $token)
    {
        abort_if(!config('modules.multisite_enabled'), 404);
        $otToken = DB::table('one_time_tokens')->where('token', $token)
            ->where('expires_at', '>', now())
            ->first();
        if (!$otToken) {
            return redirect('/' . admin_path())->with('error', 'Token login tidak valid atau sudah kadaluarsa.');
        }

        $user = User::find($otToken->user_id);
        if (!$user || $user->status !== 'active') {
            return redirect('/' . admin_path())->with('error', 'User tidak ditemukan atau tidak aktif.');
        }

        SingleDevice::lepasYangLain($user);
        Auth::login($user);
        SingleDevice::dibukaDari($request->query('d'));
        LoginGuard::rememberDevice($user);
        DB::table('one_time_tokens')->where('token', $token)->delete(); // Token hanya sekali pakai

        $request->session()->regenerate();
        $request->session()->put('masuk_lewat_tautan', $user->id);
        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => get_client_ip(),
            'active_session' => md5(md5($request->session()->id())),
        ]);
        Log::channel('daily')->info('Login berhasil', ['username' => $user->username, 'ip' => get_client_ip(), 'cara' => 'Lewat tautan sekali pakai']);

        return redirect('/' . admin_path());
    }



    public function loginForm(Request $request)
    {
        if (Auth::check()) {
            if (Auth::user()->level != 'admin' && !in_array(Auth::user()->level, (new UserController)->all_role()->toArray())) {
                Auth::logout();
                return redirect(admin_path())->with('error', 'Peran akun tidak valid.');
            }
            if ($request->ajax()) {
                return response()->json(['status' => 'success', 'redirect' => route('panel.dashboard')]);
            }
            return to_route('panel.dashboard');
        }

        // Jika multisite aktif dan diakses dari domain/subdomain tenant (bukan main domain)
        if (config('modules.multisite_enabled') && env('LOGIN_FORM_REDIRECT_TO')) {
            $redirectSetting = env('LOGIN_FORM_REDIRECT_TO');
            if ($redirectSetting) {
                $target = is_string($redirectSetting) ? trim($redirectSetting) : 'dashboard';
                if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
                    $redirectUrl = $target;
                } else {
                    $cleanTarget = str_replace(['maindomain/', 'main_domain/', 'maindomain', 'main_domain'], '', $target);
                    $cleanTarget = ltrim($cleanTarget, '/');
                    $redirectUrl = main_domain($cleanTarget);
                }

                $separator = str_contains($redirectUrl, '?') ? '&' : '?';
                $redirectUrl .= $separator . 'notice=login_required&tenant=' . urlencode($request->getHost());

                return redirect()->away($redirectUrl);
            }
        }

        // Captcha dan token baru untuk halaman yang sudah terbuka, supaya tidak perlu dimuat ulang
        if ($request->ajax()) {
            return response()->json(['status' => 'ready'] + $this->freshForm())->header('Cache-Control', 'no-store');
        }

        $viewContent = view('cms::auth.login', ['data' => self::identitas()])->render();

        // Minimize output for performance
        $compressedOutput = preg_replace('/\s+/', ' ', $viewContent);

        return response($this->scrambleScript($compressedOutput));
    }

    /** Gambar latar milik domain utama di halaman login tenant. Hanya gambar yang sedang dipakai yang bisa dibuka. */
    public function latar(string $nama)
    {
        $tema = LoginTheme::tersimpan();
        $berkas = $tema->berkasUtama();
        abort_if(!$berkas || basename($tema->image) !== $nama, 404);
        $isi = rescue(fn () => Storage::disk($berkas->file_disk)->readStream($berkas->file_path), null, false);
        abort_if(!is_resource($isi), 404);

        return response()->stream(function () use ($isi) {
            fpassthru($isi);
            fclose($isi);
        }, 200, \Leazycms\FLC\Support\UploadType::headers($berkas->file_type, $nama) + ['Cache-Control' => 'public, max-age=86400']);
    }

    /** Nama, keterangan, dan logo yang tampil di halaman login. */
    public static function identitas(): array
    {
        // Halaman login memakai logo organisasi; logo website hanya pengganti bila logo itu belum diisi
        $organisasi = get_option('logo_organisasi');
        $organisasi = is_string($organisasi) && $organisasi !== '' && media_exists($organisasi) ? $organisasi : null;
        $sumber = get_option('logo_source');
        $unggahan = LogoMaker::unggahan();
        // Sumber yang belum dipilih: logo buatan didahulukan, seperti sebelum pilihan ini ada
        $logo = $sumber === 'buatan' || ($sumber !== 'unggah' || !$unggahan) && LogoMaker::siap() ? web_logo() : ($unggahan ?? noimage());

        return [
            'title' => get_option('site_title'),
            'description' => get_option('site_description'),
            'loginsubmit' => url(admin_path()),
            'logo' => $organisasi ?? $logo,
        ];
    }

    /**
     * Acak isi <script data-acak> dengan kunci baru di setiap kunjungan, supaya kodenya tidak terbaca di sumber halaman.
     * Ini hanya menyulitkan pembaca; keamanan login tetap dijaga di server (CSRF, captcha, batas percobaan).
     */
    private function scrambleScript(string $html): string
    {
        return preg_replace_callback('#<script data-acak>(.*?)</script>#s', function ($match) {
            $code = trim(preg_replace('#/\*.*?\*/#s', '', $match[1]));
            $key = random_bytes(24);
            $scrambled = $code ^ str_repeat($key, intdiv(strlen($code), 24) + 1);
            // "/" diganti supaya tidak pernah terbentuk "//" atau "</" di dalam halaman
            $encode = fn (string $bytes) => strtr(base64_encode($bytes), '/', '_');

            return '<script>(function(a,b){var d=function(s){return Uint8Array.from(atob(s.replace(/_/g,"\x2f")),function(c){return c.charCodeAt(0)})},k=d(b);'
                . 'Function(new TextDecoder().decode(d(a).map(function(v,i){return v^k[i%k.length]})))()})("'
                . $encode($scrambled) . '","' . $encode($key) . '");</script>';
        }, $html) ?? $html;
    }

    public function loginSubmit(Request $request)
    {
        // Jika multisite aktif dan request submit login ke tenant secara langsung (bukan main domain)
        if (config('modules.multisite_enabled') && !is_main_domain()) {
            $redirectSetting = env('LOGIN_FORM_REDIRECT_TO');
            if ($redirectSetting) {
                $target = is_string($redirectSetting) ? trim($redirectSetting) : 'dashboard';
                if (str_starts_with($target, 'http://') || str_starts_with($target, 'https://')) {
                    $redirectUrl = $target;
                } else {
                    $cleanTarget = str_replace(['maindomain/', 'main_domain/', 'maindomain', 'main_domain'], '', $target);
                    $cleanTarget = ltrim($cleanTarget, '/');
                    $redirectUrl = main_domain($cleanTarget);
                }

                $separator = str_contains($redirectUrl, '?') ? '&' : '?';
                $redirectUrl .= $separator . 'notice=login_required&tenant=' . urlencode($request->getHost());

                if ($request->ajax()) {
                    return response()->json(['status' => 'error', 'redirect' => $redirectUrl, 'message' => 'Silakan login terlebih dahulu ke Dashboard.']);
                }
                return redirect()->away($redirectUrl)->with('info', 'Silakan login terlebih dahulu ke Dashboard untuk mengakses CMS Website.');
            }
        }

        $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string|max:1000',
            'captcha' => 'required|string',
        ]);

        $guard = new LoginGuard($request, $request->username);
        if ($seconds = $guard->wait()) {
            return $this->mustWait($request, $seconds);
        }

        if (!captcha_check($request->captcha)) {
            $request->session()->regenerateToken();

            return $this->failed($request, 'Kode keamanan tidak cocok. Silakan ketik kode yang baru.', 'captcha');
        }

        if (Auth::attemptWhen(array_merge(['username' => $request->username, 'password' => $request->password, 'host' => $request->getHost()], config('modules.multisite_enabled') ? ['tenant_id' => tenant()->id ?? null] : []), fn ($user) => SingleDevice::lepasYangLain($user), $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->status === 'active') {
                $guard->succeeded($user);
                $this->catat('Login berhasil', $request);
                $ip = e(get_client_ip());
                $email = e($request->input('email', $request->username));
                $url = e($request->fullUrl());
                $userAgent = e($request->userAgent());
                dispatch(function () use ($ip, $email, $url, $userAgent) {
                    $time = now()->format('Y-m-d H:i:s');

                    $message = "
<b>⚠️ LOGIN ATTEMPT</b>

<b>📍 IP Address:</b> <code>{$ip}</code>
<b>🕒 Waktu:</b> <code>{$time}</code>
<b>📧 Username:</b> <code>{$email}</code>

<b>🔗 URL:</b>
<code>{$url}</code>

<b>🖥 User Agent:</b>
<code>{$userAgent}</code>

<b>Status:</b> ⏳ Percobaan Login Berhasil
";

                    sendTelegramBotMessage($message);
                })->afterResponse();
                $user->update([
                    'last_login_at' => now(),
                    'last_login_ip' => get_client_ip(),
                    'active_session' => md5(md5($request->session()->id())),
                ]);

                $intendedUrl = redirect()->intended('/' . admin_path())->getTargetUrl();

                if ($request->ajax()) {
                    return response()->json(['status' => 'success', 'redirect' => $intendedUrl]);
                }

                return redirect($intendedUrl);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->catat('Gagal login', $request, 'Akun diblokir');

            return $this->failed($request, 'Akun ini diblokir. Hubungi pengelola situs.');
        }

        $guard->failed();
        $request->session()->regenerateToken();
        $this->catat('Gagal login', $request, 'Username atau password salah');
        $ip = get_client_ip();
        $email = e($request->input('username'));
        $url = e($request->fullUrl());
        $userAgent = e($request->userAgent());
        dispatch(function () use ($ip, $email, $url, $userAgent) {
            $time = now()->format('Y-m-d H:i:s');

            $message = "
<b>⚠️ LOGIN ATTEMPT</b>

<b>📍 IP Address:</b> <code>{$ip}</code>
<b>🕒 Waktu:</b> <code>{$time}</code>
<b>📧 Username:</b> <code>{$email}</code>

<b>🔗 URL:</b>
<code>{$url}</code>

<b>🖥 User Agent:</b>
<code>{$userAgent}</code>

<b>Status:</b> ⏳ Percobaan Login Tapi Gagal!
";

            sendTelegramBotMessage($message);
        })->afterResponse();

        // Percobaan yang mencapai batas langsung menampilkan hitung mundurnya
        if ($seconds = $guard->wait()) {
            return $this->mustWait($request, $seconds);
        }

        return $this->failed($request, 'Nama pengguna atau kata sandi salah.', 'password');
    }

    private function catat(string $pesan, Request $request, ?string $sebab = null): void
    {
        Log::channel('daily')->{$sebab ? 'warning' : 'info'}($pesan, array_filter([
            'username' => LogSensor::username($request->username), 'ip' => get_client_ip(), 'sebab' => $sebab,
        ]));
    }

    private function mustWait(Request $request, int $seconds)
    {
        $wait = $seconds > 90 ? ceil($seconds / 60) . ' menit' : $seconds . ' detik';

        return $this->failed($request, "Terlalu banyak percobaan masuk. Coba lagi dalam {$wait}.", null, ['wait' => $seconds]);
    }

    /** Jawaban login gagal. Lewat AJAX, token dan captcha pengganti ikut dikirim supaya halaman tidak dimuat ulang. */
    private function failed(Request $request, string $message, ?string $field = null, array $extra = [])
    {
        if ($request->ajax()) {
            return response()->json(['status' => 'error', 'message' => $message, 'field' => $field] + $extra + $this->freshForm());
        }

        return back()->withInput($request->only('username'))->with('error', $message);
    }

    private function freshForm(): array
    {
        session()->forget(['captcha_token', 'captcha_code']);

        return ['token' => csrf_token(), 'captcha' => captcha_src()];
    }

    public function logout(Request $request)
    {
        abort_if($request->isMethod('get'), 404);
        rescue(fn () => \Leazycms\Web\Support\PanelPush::lepas($request));
        if ($user = $request->user()) {
            Log::channel('daily')->info('Keluar dari panel', ['username' => $user->username, 'ip' => get_client_ip()]);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
