<?php

namespace Leazycms\Web\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Leazycms\Web\Models\Notification;

/**
 * Push untuk setiap pemberitahuan panel, di website utama maupun tenant. Penerimanya sama dengan yang melihatnya di
 * lonceng (Notification::visibleTo), dan hanya di perangkat yang dinyalakan sendiri oleh pemilik akun.
 */
class PanelPush
{
    public const TABEL = 'push_subscriptions';

    private const SESI = 'push_perangkat';
    private const MAKS_PERANGKAT = 10;
    private const MAKS_GAGAL = 20;

    /** Tabelnya baru ada setelah migrasi dijalankan. */
    public static function siap(): bool
    {
        return (bool) rescue(function () {
            if (Cache::get('push_tabel_ada')) {
                return true;
            }
            $ada = Schema::hasTable(self::TABEL);
            if ($ada) {
                Cache::put('push_tabel_ada', true, 86400);
            }

            return $ada;
        }, false, false);
    }

    /** @return string sidik perangkat */
    public static function simpan(Request $request, object $user, string $endpoint, string $p256dh, string $auth): string
    {
        $sidik = hash('sha256', $endpoint);
        $isi = [
            'user_id' => $user->id, 'tenant_id' => self::tenantIni(), 'endpoint' => $endpoint, 'p256dh' => $p256dh, 'auth' => $auth,
            'sandi' => self::sandi($user->password), 'asal' => SingleDevice::asalPanel($request), 'perangkat' => self::namaPerangkat((string) $request->userAgent()),
            'gagal' => 0, 'updated_at' => now(),
        ];
        DB::table(self::TABEL)->upsert([$isi + ['endpoint_hash' => $sidik, 'created_at' => now()]], ['endpoint_hash'], array_keys($isi));
        $lama = DB::table(self::TABEL)->where('user_id', $user->id)->orderByDesc('updated_at')->orderByDesc('id')->pluck('id')->slice(self::MAKS_PERANGKAT);
        DB::table(self::TABEL)->whereIn('id', $lama->all())->delete();
        $request->session()->put(self::SESI, $sidik);

        return $sidik;
    }

    public static function tersimpan(Request $request): bool
    {
        $sidik = $request->session()->get(self::SESI);

        return $sidik && DB::table(self::TABEL)->where('endpoint_hash', $sidik)->where('user_id', $request->user()?->id)->exists();
    }

    /** Perangkat ini berhenti menerima push: dimatikan sendiri, atau pemiliknya menekan Keluar. */
    public static function lepas(Request $request): void
    {
        $sidik = $request->session()->pull(self::SESI);
        if ($sidik && self::siap()) {
            DB::table(self::TABEL)->where('endpoint_hash', $sidik)->delete();
        }
    }

    /** Keluar dari dashboard pelanggan, lihat SingleDevice::tutupPanel(). */
    public static function lepasDari(string $asal): void
    {
        if (self::siap()) {
            DB::table(self::TABEL)->where('asal', $asal)->delete();
        }
    }

    /** Dipanggil setiap ada pemberitahuan baru. Dikirim setelah halaman terkirim supaya pengunjung tidak menunggu. */
    public static function siarkan(Notification $n): void
    {
        rescue(function () use ($n) {
            if (!self::siap() || ($tujuan = self::penerima($n))->isEmpty()) {
                return;
            }
            $isi = self::isi((string) $n->title, (string) $n->message, route('notifreader', $n->id, false), (string) $n->id);
            $kirim = fn () => rescue(fn () => self::kirim($tujuan, $isi));
            app()->runningInConsole() ? $kirim() : dispatch($kirim)->afterResponse();
        });
    }

    public static function kirimContoh(string $sidik): bool
    {
        $tujuan = DB::table(self::TABEL)->where('endpoint_hash', $sidik)->get()->keyBy('id');
        $kode = self::kirim($tujuan, self::isi('Pemberitahuan sudah aktif', 'Pemberitahuan panel akan muncul di perangkat ini.', route('notifications.index', [], false), 'contoh'));

        return $kode && min($kode) >= 200 && max($kode) < 300;
    }

    private static function kirim($tujuan, string $isi): array
    {
        $kode = WebPush::kirim($tujuan, $isi);
        $berhasil = array_keys(array_filter($kode, fn ($k) => $k >= 200 && $k < 300));
        // 404 dan 410: izin dicabut atau browsernya sudah dihapus
        $mati = array_keys(array_filter($kode, fn ($k) => in_array($k, [404, 410], true)));
        $gagal = array_diff(array_keys($kode), $berhasil, $mati);
        DB::table(self::TABEL)->whereIn('id', $berhasil)->update(['gagal' => 0, 'terkirim_at' => now()]);
        DB::table(self::TABEL)->whereIn('id', $mati)->delete();
        if ($gagal) {
            DB::table(self::TABEL)->whereIn('id', $gagal)->increment('gagal');
            DB::table(self::TABEL)->whereIn('id', $gagal)->where('gagal', '>=', self::MAKS_GAGAL)->delete();
            logger()->warning('Push pemberitahuan gagal terkirim', ['kode' => array_count_values(array_intersect_key($kode, array_flip($gagal)))]);
        }

        return $kode;
    }

    private static function penerima(Notification $n)
    {
        $baris = DB::table(self::TABEL . ' as p')->join('users as u', 'u.id', '=', 'p.user_id')->where('u.status', 'active')
            ->when($n->user_id, fn ($q) => $q->where('p.user_id', $n->user_id), function ($q) use ($n) {
                $q->where('u.level', 'admin');
                if (config('modules.multisite_enabled')) {
                    $q->where('p.tenant_id', self::tenantDari((string) $n->url));
                }
            })
            ->get(['p.id', 'p.endpoint', 'p.p256dh', 'p.auth', 'p.sandi', 'u.password']);

        // Password diganti: perangkat lama tidak menerima apa pun sampai pemiliknya masuk lagi di sana
        return $baris->filter(fn ($b) => hash_equals(self::sandi($b->password), $b->sandi))->keyBy('id');
    }

    /** Pemberitahuan umum milik website yang alamatnya dituju, sama seperti di lonceng. */
    private static function tenantDari(string $url): ?int
    {
        $host = preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
        $id = $host === '' ? null : DB::table('tenants')->where('domain', $host)->value('id');

        return $id ? (int) $id : self::tenantIni();
    }

    private static function tenantIni(): ?int
    {
        return config('modules.multisite_enabled') ? (tenant()?->id) : null;
    }

    private static function isi(string $judul, string $teks, string $url, string $tanda): string
    {
        $bersih = fn (string $s, int $maks) => Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($s)))), $maks);
        $ikon = get_option('icon');

        return json_encode(
            ['judul' => $bersih($judul, 120), 'teks' => $bersih($teks, 300), 'url' => $url, 'tanda' => $tanda, 'ikon' => $ikon && is_string($ikon) ? url($ikon) : null],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    }

    private static function sandi(?string $password): string
    {
        return hash_hmac('sha256', 'push|' . $password, (string) config('app.key'));
    }

    private static function namaPerangkat(string $ua): string
    {
        $cari = fn (array $daftar) => collect($daftar)->first(fn ($nama, $pola) => stripos($ua, (string) $pola) !== false);
        $browser = $cari(['Edg' => 'Edge', 'OPR' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'Safari' => 'Safari']) ?? 'Browser';
        $sistem = $cari(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'Linux' => 'Linux']);

        return $browser . ($sistem ? " di $sistem" : '');
    }
}
