<?php
namespace Leazycms\Web\Support;

class DeviceDetector
{
public static function detect(?string $userAgent): string
{
$ua = strtolower($userAgent ?? '');

$mobileKeywords = [
'android', 'iphone', 'ipad', 'ipod', 'mobile',
'windows phone', 'opera mini', 'blackberry'
];

foreach ($mobileKeywords as $keyword) {
if (str_contains($ua, $keyword)) {
return 'mobile';
}
}

return 'desktop';
}

    /** Nama browser dari user agent. Hampir semuanya juga menyebut Chrome dan Safari, jadi keduanya diperiksa terakhir. */
    public static function browser(?string $userAgent): string
    {
        $daftar = [
            'Facebook' => '/FBAN|FBAV|FB_IAB/',
            'Instagram' => '/Instagram/',
            'TikTok' => '/TikTok|musical_ly|BytedanceWebview/i',
            'Edge' => '/\bEdg(e|A|iOS)?\//',
            'Opera' => '/\bOPR\/|\bOPT\/|Opera/',
            'Samsung Internet' => '/SamsungBrowser/',
            'UC Browser' => '/UCBrowser|UBrowser/',
            'Browser Xiaomi' => '/MiuiBrowser/',
            'Browser Oppo/Vivo' => '/HeyTapBrowser|OppoBrowser|VivoBrowser/',
            'Browser Huawei' => '/HuaweiBrowser/',
            'Yandex' => '/YaBrowser/',
            'Firefox' => '/Firefox\/|FxiOS\//',
            'Internet Explorer' => '/MSIE |Trident\//',
            'Chrome' => '/Chrome\/|CriOS\/|Chromium\//',
            'Safari' => '/Version\/[\d.]+.*Safari\//',
        ];
        foreach ($daftar as $nama => $pola) {
            if (preg_match($pola, (string) $userAgent)) {
                return $nama;
            }
        }

        return 'Lainnya';
    }

    /** Nama sistem operasi dari user agent. Urutannya penting: Android juga menyebut Linux, iPhone juga menyebut Mac OS X. */
    public static function os(?string $userAgent): string
    {
        $daftar = [
            'Windows' => '/windows/i',
            'iOS' => '/iphone|ipad|ipod|\bios\b/i',
            'Smart TV' => '/smart-?tv|tizen|web0s|webos|appletv|android tv|bravia/i',
            'HarmonyOS' => '/harmonyos|openharmony/i',
            'Android' => '/android/i',
            'ChromeOS' => '/\bcros\b/i',
            'macOS' => '/macintosh|mac os x/i',
            'Linux' => '/linux|x11|ubuntu/i',
        ];
        foreach ($daftar as $nama => $pola) {
            if (preg_match($pola, (string) $userAgent)) {
                return $nama;
            }
        }

        return 'Lainnya';
    }
}