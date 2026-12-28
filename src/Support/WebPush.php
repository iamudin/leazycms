<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Web Push standar browser: isi disandikan (RFC 8291, aes128gcm) dan pengirimnya dikenali lewat VAPID (RFC 8292).
 * Kunci VAPID diturunkan dari APP_KEY, jadi tidak ada kunci lain yang perlu dibuat, disimpan, atau dicadangkan.
 */
class WebPush
{
    private const N = 'ffffffff00000000ffffffffffffffffbce6faada7179e84f3b9cac2fc632551';

    /** Alamat push hanya milik penyedia browser; selain ini server tidak boleh disuruh mengirim ke sana. */
    private const PENYEDIA = '/^(fcm\.googleapis\.com|android\.googleapis\.com|([a-z0-9-]+\.)*push\.services\.mozilla\.com|([a-z0-9-]+\.)*push\.apple\.com|([a-z0-9-]+\.)*notify\.windows\.com)$/';

    public static function alamatSah(string $endpoint): bool
    {
        $u = parse_url($endpoint);

        return strlen($endpoint) <= 1500 && !preg_match('/[\s\\\\]/', $endpoint) && ($u['scheme'] ?? '') === 'https'
            && !isset($u['port']) && !isset($u['user']) && !isset($u['pass'])
            && preg_match(self::PENYEDIA, strtolower($u['host'] ?? '')) === 1;
    }

    public static function kunciSah(string $p256dh, string $auth): bool
    {
        $titik = self::urai($p256dh);

        return strlen($titik) === 65 && $titik[0] === "\x04" && strlen(self::urai($auth)) === 16 && self::kunciPublik($titik) !== false;
    }

    /** Kunci publik untuk pushManager.subscribe() di browser. */
    public static function kunciServer(): string
    {
        return self::base64(self::titik(self::vapid()));
    }

    /**
     * @param  iterable<object>  $tujuan  baris dengan endpoint, p256dh, auth
     * @return array<int|string,int> kunci baris => kode HTTP (0 bila tidak tersambung)
     */
    public static function kirim(iterable $tujuan, string $isi, int $tahan = 86400): array
    {
        $vapid = self::vapid();
        $token = [];
        $hasil = [];
        foreach (collect($tujuan)->chunk(20) as $rombongan) {
            $jawaban = Http::pool(function (Pool $pool) use ($rombongan, $isi, $tahan, $vapid, &$token) {
                foreach ($rombongan as $kunci => $t) {
                    $u = parse_url($t->endpoint);
                    $asal = $u['scheme'] . '://' . $u['host'];
                    $token[$asal] ??= self::jwt($asal, $vapid);
                    $pool->as((string) $kunci)->connectTimeout(4)->timeout(8)->withoutRedirecting()
                        ->withHeaders(['TTL' => (string) $tahan, 'Urgency' => 'high', 'Content-Encoding' => 'aes128gcm', 'Authorization' => $token[$asal]])
                        ->withBody(self::sandikan($isi, self::urai($t->p256dh), self::urai($t->auth)), 'application/octet-stream')
                        ->post($t->endpoint);
                }
            });
            foreach ($rombongan as $kunci => $t) {
                $r = $jawaban[(string) $kunci] ?? null;
                $hasil[$kunci] = $r instanceof \Illuminate\Http\Client\Response ? $r->status() : 0;
            }
        }

        return $hasil;
    }

    /** $garam dan $rahasia hanya diisi oleh tes, untuk mencocokkan dengan contoh resmi di RFC 8291. */
    public static function sandikan(string $isi, string $penerima, string $auth, ?string $garam = null, ?string $rahasia = null): string
    {
        $garam ??= random_bytes(16);
        $kunci = self::kunciPrivat($rahasia ?? self::skalar(random_bytes(32), 'sekali'));
        $pengirim = self::titik($kunci);
        $bersama = openssl_pkey_derive(self::kunciPublik($penerima), $kunci, 32);
        if ($bersama === false) {
            throw new RuntimeException('Kunci push perangkat tidak bisa dipakai.');
        }
        $bahan = hash_hkdf('sha256', $bersama, 32, "WebPush: info\0" . $penerima . $pengirim, $auth);
        $sandi = openssl_encrypt(
            $isi . "\x02",
            'aes-128-gcm',
            hash_hkdf('sha256', $bahan, 16, "Content-Encoding: aes128gcm\0", $garam),
            OPENSSL_RAW_DATA,
            hash_hkdf('sha256', $bahan, 12, "Content-Encoding: nonce\0", $garam),
            $cap
        );

        return $garam . pack('N', 4096) . chr(65) . $pengirim . $sandi . $cap;
    }

    private static function jwt(string $asal, \OpenSSLAsymmetricKey $kunci): string
    {
        $isi = self::base64('{"typ":"JWT","alg":"ES256"}') . '.' . self::base64(json_encode(
            ['aud' => $asal, 'exp' => time() + 43200, 'sub' => preg_replace('/^http:/', 'https:', rtrim((string) config('app.url'), '/'))],
            JSON_UNESCAPED_SLASHES
        ));
        openssl_sign($isi, $der, $kunci, OPENSSL_ALGO_SHA256);

        return 'vapid t=' . $isi . '.' . self::base64(self::tandaMentah($der)) . ', k=' . self::base64(self::titik($kunci));
    }

    /** Tanda tangan OpenSSL (DER) menjadi r||s, masing-masing 32 byte. */
    private static function tandaMentah(string $der): string
    {
        $r = substr($der, 4, ord($der[3]));
        $s = substr($der, 6 + strlen($r));

        return implode('', array_map(fn ($b) => str_pad(ltrim($b, "\0"), 32, "\0", STR_PAD_LEFT), [$r, $s]));
    }

    private static function vapid(): \OpenSSLAsymmetricKey
    {
        return self::kunciPrivat(self::skalar((string) config('app.key'), 'leazycms web push vapid'));
    }

    private static function skalar(string $bahan, string $untuk): string
    {
        for ($i = 0; ; $i++) {
            $d = hash_hkdf('sha256', $bahan, 32, "$untuk|$i");
            if (trim($d, "\0") !== '' && strcmp(bin2hex($d), self::N) < 0) {
                return $d;
            }
        }
    }

    private static function kunciPrivat(string $d): \OpenSSLAsymmetricKey
    {
        $kunci = openssl_pkey_get_private(self::pem('EC PRIVATE KEY', "\x30\x31\x02\x01\x01\x04\x20" . $d . "\xa0\x0a\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07"));

        return $kunci ?: throw new RuntimeException('OpenSSL di server ini tidak mendukung kunci P-256.');
    }

    private static function kunciPublik(string $titik): \OpenSSLAsymmetricKey|false
    {
        return openssl_pkey_get_public(self::pem('PUBLIC KEY', hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $titik));
    }

    private static function titik(\OpenSSLAsymmetricKey $kunci): string
    {
        $ec = openssl_pkey_get_details($kunci)['ec'];

        return "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    }

    private static function pem(string $jenis, string $der): string
    {
        return "-----BEGIN $jenis-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END $jenis-----\n";
    }

    public static function base64(string $b): string
    {
        return rtrim(strtr(base64_encode($b), '+/', '-_'), '=');
    }

    public static function urai(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/'), true);
    }
}
