<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Alamat IP pengunjung. Header dari pengirim hanya dipercaya bila permintaannya benar datang lewat Cloudflare atau
 * proxy di server sendiri, karena siapa pun bisa menulis header itu.
 */
class ClientIp
{
    /** https://www.cloudflare.com/ips (diperiksa 2026-12-26) */
    private const CLOUDFLARE = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
        '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    public static function of(Request $request): ?string
    {
        $ip = $request->server('REMOTE_ADDR');
        if (!self::valid($ip)) {
            return $request->getClientIp();
        }

        // Nginx atau cloudflared di server yang sama: pengirim aslinya ada di urutan terakhir X-Forwarded-For
        if (IpUtils::isPrivateIp($ip)) {
            $hops = array_reverse(array_map('trim', explode(',', (string) $request->headers->get('X-Forwarded-For'))));
            foreach ($hops as $hop) {
                if (!self::valid($hop)) {
                    break;
                }
                $ip = $hop;
                if (!IpUtils::isPrivateIp($hop)) {
                    break;
                }
            }
        }

        if (IpUtils::checkIp($ip, self::CLOUDFLARE)) {
            $visitor = trim((string) $request->headers->get('CF-Connecting-IP'));

            return self::valid($visitor) ? $visitor : $ip;
        }

        // Aplikasi yang mengatur trusted proxy sendiri tetap dihormati
        return $ip === $request->server('REMOTE_ADDR') ? ($request->getClientIp() ?: $ip) : $ip;
    }

    private static function valid(mixed $ip): bool
    {
        return is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) !== false;
    }
}
