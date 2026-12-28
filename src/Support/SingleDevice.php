<?php

namespace Leazycms\Web\Support;

use Illuminate\Auth\Events\Login;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * "Ingat saya" di website yang membatasi satu akun satu perangkat.
 *
 * Setelah sesi habis, cookie "Ingat saya" membuka sesi baru yang ID-nya tidak sama dengan active_session.
 * Sesi itu ditandai dengan token yang dipakainya, dan sah selama token akun belum diganti oleh login lain.
 */
class SingleDevice
{
    private const TANDA = 'masuk_diingat';
    private const DARI = 'panel_dari';

    /** Dijalankan tepat sebelum login baru: cookie "Ingat saya" di perangkat lain tidak berlaku lagi. */
    public static function lepasYangLain($user): bool
    {
        if (get_option('allow_multi_login') != '1') {
            Auth::getProvider()->updateRememberToken($user, Str::random(60));
        }

        return true;
    }

    /** Tandai sesi yang dibuka oleh cookie "Ingat saya", bukan oleh kata sandi. */
    public static function tandai(Login $event): void
    {
        session()->forget(self::DARI);
        $guard = Auth::guard($event->guard);
        if (!method_exists($guard, 'viaRemember') || !$guard->viaRemember()) {
            return;
        }
        // Kunci cookie sama untuk semua tenant, jadi cookie dari website lain tidak diterima
        if (config('modules.multisite_enabled') && (int) $event->user->tenant_id !== (int) (tenant()->id ?? 0)) {
            return;
        }
        // Kata sandi sudah diganti sejak cookie dibuat: harus masuk ulang
        $cookie = explode('|', (string) request()->cookies->get($guard->getRecallerName()));
        if (!hash_equals($guard->hashPasswordForCookie($event->user->getAuthPassword()), $cookie[2] ?? '')) {
            return;
        }
        session([self::TANDA => self::sidik($event->user)]);
    }

    /** active_session kosong berarti akun sengaja dikeluarkan dari semua perangkat. */
    public static function diingat(Request $request, $user): bool
    {
        $tanda = $request->session()->get(self::TANDA);

        return $user->active_session && is_string($tanda) && hash_equals(self::sidik($user), $tanda);
    }

    /** Panel ini dibuka lewat tautan dari dashboard; $asal menandai perangkatnya (dikirim di alamat sebagai "d"). */
    public static function dibukaDari(mixed $asal): void
    {
        if (is_string($asal) && preg_match('/^[a-f0-9]{64}$/', $asal)) {
            session([self::DARI => [$asal, microtime(true)]]);
        }
    }

    /** Tutup semua panel yang dibuka dari dashboard di perangkat itu. Cukup diingat selama sesi panel bisa bertahan. */
    public static function tutupPanel(string $asal): void
    {
        Cache::put('panel_tutup:' . $asal, microtime(true), now()->addMinutes((int) config('session.lifetime') + 10));
        PanelPush::lepasDari($asal);
    }

    public static function asalPanel(Request $request): ?string
    {
        return $request->session()->get(self::DARI)[0] ?? null;
    }

    public static function panelDitutup(Request $request): bool
    {
        [$asal, $sejak] = $request->session()->get(self::DARI) ?? [null, 0];

        return $asal && (float) Cache::get('panel_tutup:' . $asal, 0) >= $sejak;
    }

    private static function sidik($user): string
    {
        return hash_hmac('sha256', $user->getAuthIdentifier() . '|' . $user->getRememberToken(), (string) config('app.key'));
    }
}
