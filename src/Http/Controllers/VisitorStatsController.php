<?php

namespace Leazycms\Web\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Intervention\Image\Laravel\Facades\Image;

class VisitorStatsController extends Controller
{

    /** Logo website untuk pengunjung; ?latar=gelap memberi versi bertulisan putih. Alamat berversi (?v=) boleh disimpan lama, yang polos harus sering diperiksa ulang. */
    public function logoGenerator()
    {
        $logo = \Leazycms\Web\Support\LogoMaker::dariAlamat(request());
        $tetap = request()->query('v') === $logo->kunci();
        $gelap = request()->query('latar') === 'gelap';
        $kepala = ['ETag' => '"' . $logo->kunci() . ($gelap ? '-g' : '') . '"', 'Cache-Control' => $tetap ? 'public, max-age=31536000, immutable' : 'public, max-age=300'];
        if (request()->header('If-None-Match') === $kepala['ETag']) {
            return response('', 304, $kepala);
        }

        return response($logo->webp($gelap), 200, $kepala + ['Content-Type' => 'image/webp']);
    }

    public function headerImage()
    {
        $host = request()->getHost();
        $now = Carbon::now();
        $tenantId = app()->has('tenant') ? tenant()->id : null;

        $referer = request()->headers->get('referer');

        if (!$referer || strpos($referer, $host) === false) {
            return redirect('/');
        }

        $ip = get_client_ip();
        $agent = request()->header('User-Agent');

        /* =========================
           ONLINE USER
        ==========================*/

        $onlineQuery = DB::table('analytics_visitors')
            ->where('domain', $host)
            ->where('device', '!=', 'bot')
            ->whereBetween('last_seen_at', [$now->copy()->subMinutes(5), $now->copy()->addMinutes(5)]);

        if ($tenantId) {
            $onlineQuery->where('tenant_id', $tenantId);
        }

        $onlineVisitors = $onlineQuery->count();

        /* =========================
           RANGE
        ==========================*/

        $today = $now->toDateString();
        $yesterday = $now->copy()->subDay()->toDateString();
        $weekStart = $now->copy()->startOfWeek()->toDateString();
        $monthStart = $now->copy()->startOfMonth()->toDateString();

        /* =========================
           PAGEVIEW
        ==========================*/

        $baseQuery = DB::table('analytics_daily')
            ->where('domain', $host);

        if ($tenantId) {
            $baseQuery->where('tenant_id', $tenantId);
        }

        $todayViews = (clone $baseQuery)
            ->where('type', 'page_view')
            ->where('date', $today)
            ->sum('count');

        $yesterdayViews = (clone $baseQuery)
            ->where('type', 'page_view')
            ->where('date', $yesterday)
            ->sum('count');

        $weekViews = (clone $baseQuery)
            ->where('type', 'page_view')
            ->where('date', '>=', $weekStart)
            ->sum('count');

        $monthViews = (clone $baseQuery)
            ->where('type', 'page_view')
            ->where('date', '>=', $monthStart)
            ->sum('count');

        /* =========================
           UNIQUE VISITOR
        ==========================*/

        $uniqueVisitorsToday = (clone $baseQuery)
            ->where('type', 'unique_total')
            ->where('key', 'site')
            ->where('date', $today)
            ->value('count') ?? 0;

        /* =========================
           DEVICE INFO
        ==========================*/

        $browser = $this->getBrowser($agent);
        $device = $this->getDevice($agent);
        $os = $this->getOS($agent);

        /* =========================
           GENERATE IMAGE
        ==========================*/

        $img = Image::createImage(800, 730)->fill('rgba(0,0,0,0.65)');
        $fontPath = public_path('backend/fonts/captcha.ttf');

        $y = 70;

        $img->text('Statistik Pengunjung :', 30, $y, function ($font) use ($fontPath) {
            $font->filename($fontPath);
            $font->size(40);
            $font->color('#ffffff');
        });

        $y += 60;

        $data = [

            'Sedang Online' => $onlineVisitors,
            'Unik Hari ini' => $uniqueVisitorsToday,
            '---------------------------------------' => null,

            'Pageview Hari ini' => number_format($todayViews),
            'Kemarin' => number_format($yesterdayViews),
            'Minggu ini' => number_format($weekViews),
            'Bulan ini' => number_format($monthViews),

            '---------------------------------------' => null,

            'IP Address' => $ip,
            'Browser' => $browser,
            'Perangkat' => $device,
            'Sistem Operasi' => $os,

        ];

        foreach ($data as $label => $value) {

            $img->text($label, 30, $y, function ($font) use ($fontPath) {
                $font->filename($fontPath);
                $font->size(32);
                $font->color('#ffffff');
            });

            if (!is_null($value)) {

                $img->text($value, 770, $y, function ($font) use ($fontPath) {
                    $font->filename($fontPath);
                    $font->size(32);
                    $font->color('#ffdd00');
                    $font->align('right');
                });

            }

            $y += 55;
        }

        $output = $img->encodeUsingFileExtension('png')->toString();
        return response($output)->header('Content-Type', 'image/png');
    }


    private function getBrowser($agent)
    {
        return \Leazycms\Web\Support\DeviceDetector::browser($agent);
    }

    private function getDevice($agent)
    {
        if (preg_match('/Mobile/i', $agent))
            return 'Mobile';
        if (preg_match('/Tablet/i', $agent))
            return 'Tablet';
        return 'Desktop';
    }

    private function getOS($agent)
    {
        return \Leazycms\Web\Support\DeviceDetector::os($agent);
    }

}
