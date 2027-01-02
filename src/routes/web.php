<?php
use Illuminate\Support\Facades\Route;
use Leazycms\Web\Http\Controllers\ExtController;
use Leazycms\Web\Http\Controllers\WebController;
use Leazycms\Web\Http\Controllers\NotFoundController;
use Leazycms\Web\Middleware\TrackVisitor;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Leazycms\FLC\Controllers\FileManagerController;

Route::fallback(function () {
    return app(NotFoundController::class)->error404();
})->middleware('web');

$modules = collect(get_module())->where('name', '!=', 'page')->where('active', true)->where('public', true);
foreach ($modules as $modul) {
    Route::controller(WebController::class)
        ->prefix($modul->name)
        ->middleware(['public', TrackVisitor::class])
        ->group(function () use ($modul) {
            if ($modul->web->index) {
                Route::match(['get', 'post'], '/', 'index');
            }
            if ($modul->form->post_parent) {
                Route::get('/' . $modul->form->post_parent[1] . '/{slug?}', 'post_parent');
            }
            // Dibuka atau ditutup di Pengaturan > Akses API; kunjungannya tidak dihitung sebagai pengunjung
            Route::get('api/{id?}', \Leazycms\Web\Http\Controllers\ApiController::class)->where('id', '[A-Za-z0-9_-]+')->withoutMiddleware(TrackVisitor::class);
            if ($modul->web->detail) {
                Route::match(['get', 'post'], '/{slug}', 'detail');
            }
            if ($modul->web->archive) {
                Route::match(['get', 'post'], 'archive/{year?}/{month?}/{date?}', 'archive')->where(['year' => '20[0-9]{2}', 'month' => '(0[1-9]|1[0-2])', 'date' => '(0[1-9]|[12][0-9]|3[01])']);
            }
            if ($modul->form->category) {
                Route::match(['get', 'post'], 'category/{slug}', 'category');
            }

        });
}
Route::match(['get', 'post'], 'tags/{slug}', [WebController::class, 'tags'])->name('tag.posts')->middleware(['public', TrackVisitor::class]);
Route::match(['get', 'post'], 'author/{slug?}', [WebController::class, 'author'])->name('author.posts')->middleware(['public', TrackVisitor::class]);
Route::match(['get', 'post'], 'search/{slug?}', [WebController::class, 'search'])->where('slug', '[a-zA-Z0-9\-]+')->name('search.posts')->middleware(['public', TrackVisitor::class])->withoutMiddleware([VerifyCsrfToken::class]);
Route::match(['get', 'post'], 'sitemap.xml', [ExtController::class, 'sitemap_xml'])->name('sitemap');
Route::match(['get', 'post'], 'sitemap_{part}.xml', [ExtController::class, 'sitemap_part'])->whereNumber('part')->name('sitemap.part');
Route::get('lz-kunjungan', [ExtController::class, 'kunjungan'])->name('lz.kunjungan')->middleware('throttle:120,1');
Route::get('ads.txt', [ExtController::class, 'ads_txt'])->name('ads.txt');
Route::match(['get', 'post'], 'favicon/site.manifest', [ExtController::class, 'manifest'])->name('manifest');
Route::match(['get', 'post'], 'favicon/swk.js', [ExtController::class, 'service_worker'])->name('serviceworker');
Route::get('captcha/refresh', [ExtController::class, 'refresh_captcha'])->name('captcha.refresh');
Route::get('captcha-image/{session}.webp', [ExtController::class, 'generate_captcha'])->name('captcha');
Route::get('lz-tts', [ExtController::class, 'tts'])->name('lz.tts');
// AJAX validation route removed, now handled by WebController


if (config('modules.multisite_enabled')) {
    Route::get('favicon.icon', [FileManagerController::class, 'favicon'])->name('favicon');
}

if ($webroute = get_non_domain_routes()) {
    foreach ($webroute as $wr) {
        if (!empty($wr['domain'])) {
            Route::middleware(['public', TrackVisitor::class])->domain($wr['domain'])->group(function () use ($wr) {
                Route::match(is_array($wr['method']) ? $wr['method'] : [$wr['method']], $wr['path'], [$wr['controller'], $wr['function']])->name($wr['name']);
            });
        } else {
            Route::middleware(['public', TrackVisitor::class])->group(function () use ($wr) {
                Route::match(is_array($wr['method']) ? $wr['method'] : [$wr['method']], $wr['path'], [$wr['controller'], $wr['function']])->name($wr['name']);
            });
        }
    }
}

Route::match(['get', 'post'], '/', [WebController::class, 'home'])->name('home')->middleware(['public', TrackVisitor::class]);
Route::get('logo.webp', [Leazycms\Web\Http\Controllers\VisitorStatsController::class, 'logoGenerator'])->name('logo');
Route::get('stats.webp', [Leazycms\Web\Http\Controllers\VisitorStatsController::class, 'headerImage'])->name('stats');
Route::get('stats.json', [Leazycms\Web\Http\Controllers\VisitorStatsController::class, 'angka'])->name('stats.angka');
Route::post('pollingentry/submit', [WebController::class, 'pollingsubmit'])->name('pollingsubmit')->middleware('throttle:20,1');
Route::get('polling/{keyword}', [WebController::class, 'polling'])->where('keyword', '[a-z0-9_-]+')->name('polling.tampil')->middleware(['public', TrackVisitor::class]);
Route::controller(\Leazycms\Web\Http\Controllers\BannerOrderController::class)->prefix('pasang-banner')->name('sewa')->middleware('public')->group(function () {
    // Alamat pesanan bersifat rahasia, jadi hanya halaman depannya yang dicatat di statistik
    Route::get('/', 'formulir')->middleware(TrackVisitor::class);
    Route::post('/', 'pesan')->name('.pesan')->middleware('throttle:10,10,sewa-kirim');
    Route::get('{kode}', 'pesanan')->where('kode', '[a-z0-9]{32}')->name('.lihat')->middleware('throttle:60,1,sewa-lihat');
    Route::get('{kode}/gambar', 'gambar')->where('kode', '[a-z0-9]{32}')->name('.gambar')->middleware('throttle:60,1,sewa-lihat');
    Route::post('{kode}/bukti', 'bukti')->where('kode', '[a-z0-9]{32}')->name('.bukti')->middleware('throttle:10,10,sewa-kirim');
    Route::post('{kode}/batal', 'batal')->where('kode', '[a-z0-9]{32}')->name('.batal')->middleware('throttle:10,10,sewa-kirim');
});
Route::post('form-submit/{module}', [WebController::class, 'formSubmit'])->name('post.form.submit')->middleware(['public', TrackVisitor::class, 'throttle:20,1']);
Route::match(['get', 'post'], 'lz-track/{module}', [WebController::class, 'track'])->name('post.track')->middleware(['public', TrackVisitor::class, 'throttle:30,1']);
Route::get('lz-track/{module}/{post}/pdf', [WebController::class, 'trackPdf'])->name('post.track.pdf')->whereNumber('post')->middleware(['public', 'throttle:10,1']);

Route::match(['get', 'post'], '/{slug}', [WebController::class, 'detail'])
    ->where('slug', '(?!(?:' . implode('|', array_merge(
        [admin_path(), 'search', 'tags', 'author', 'sitemap.xml', 'favicon.icon', 'logo.webp', 'stats.webp', 'lz-tts', 'form-submit', 'lz-track', 'coba-admin', 'pasang-banner'],
        $modules->pluck('name')->toArray()
    )) . ')$)[a-zA-Z0-9-_]+')
    ->middleware(['public', TrackVisitor::class]);
