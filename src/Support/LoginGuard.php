<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Leazycms\Web\Models\User;

/**
 * Pembatas login panel admin. Setiap kali batas gagal tercapai, waktu tunggunya naik satu tingkat.
 *
 * - pasangan IP dan akun: batas dari pengaturan "time_limit_login"
 * - satu IP untuk akun apa pun: menahan tebakan ke banyak nama pengguna
 * - satu akun dari semua IP: menahan serangan dari banyak IP. Perangkat yang pernah berhasil masuk ke akun itu
 *   tidak terkena batas ini, supaya penyerang tidak bisa mengunci pemiliknya.
 */
class LoginGuard
{
    public const DEVICE_COOKIE = 'cms_device';

    /** Tingkat tunggu diingat selama ini sejak penguncian terakhir. */
    private const LEVEL_MEMORY = 86400;

    private array $rules;

    public function __construct(private Request $request, private string $username)
    {
        $this->username = mb_strtolower(trim($username));
        $ip = (string) get_client_ip();
        $account = $request->getHost() . '|' . $this->username;
        $limit = max(1, (int) (get_option('time_limit_login') ?: 5));

        $this->rules = [
            'pair' => ['key' => "$ip|$account", 'max' => $limit, 'window' => 3600, 'steps' => [60, 900, 3600]],
            'ip' => ['key' => $ip, 'max' => max(20, $limit * 4), 'window' => 600, 'steps' => [600, 3600]],
        ];
        if (!$this->isKnownDevice()) {
            $this->rules['account'] = ['key' => $account, 'max' => max(20, $limit * 4), 'window' => 3600, 'steps' => [900, 3600]];
        }
    }

    /** Sisa waktu tunggu dalam detik, 0 bila boleh mencoba. */
    public function wait(): int
    {
        $until = 0;
        foreach (array_keys($this->rules) as $rule) {
            $until = max($until, (int) Cache::get($this->key($rule, 'until'), 0));
        }

        return max(0, $until - now()->getTimestamp());
    }

    public function failed(): void
    {
        foreach ($this->rules as $rule => $config) {
            if (RateLimiter::hit($this->key($rule, 'fails'), $config['window']) < $config['max']) {
                continue;
            }

            $level = (int) Cache::get($this->key($rule, 'level'), 0);
            $seconds = $config['steps'][min($level, count($config['steps']) - 1)];
            Cache::put($this->key($rule, 'until'), now()->getTimestamp() + $seconds, $seconds);
            Cache::put($this->key($rule, 'level'), $level + 1, self::LEVEL_MEMORY);
            RateLimiter::clear($this->key($rule, 'fails'));

            Log::channel('daily')->critical("Login ditahan {$seconds} detik", ['batas' => $rule, 'username' => LogSensor::username($this->username), 'ip' => get_client_ip()]);
        }
    }

    /** Hitungan per IP dan per akun sengaja tidak dihapus: penyerang yang punya satu akun sah tidak boleh bisa mengosongkannya. */
    public function succeeded(User $user): void
    {
        RateLimiter::clear($this->key('pair', 'fails'));
        Cache::forget($this->key('pair', 'level'));
        self::rememberDevice($user);
    }

    public static function rememberDevice(User $user): void
    {
        Cookie::queue(self::DEVICE_COOKIE, self::deviceToken($user), 60 * 24 * 180);
    }

    private function isKnownDevice(): bool
    {
        $token = $this->request->cookie(self::DEVICE_COOKIE);
        if (!is_string($token) || $token === '') {
            return false;
        }
        $user = User::where('username', $this->username)->where('host', $this->request->getHost())->first();

        return $user && hash_equals(self::deviceToken($user), $token);
    }

    /** Terikat ke kata sandi, jadi semua perangkat harus dikenali ulang setelah kata sandi diganti. */
    private static function deviceToken(User $user): string
    {
        return hash_hmac('sha256', 'cms-device|' . $user->id . '|' . $user->password, (string) config('app.key'));
    }

    private function key(string $rule, string $part): string
    {
        return "login_guard:{$rule}:{$part}:" . sha1($this->rules[$rule]['key']);
    }
}
