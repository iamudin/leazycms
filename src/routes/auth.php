<?php
use Illuminate\Support\Facades\Route;
use Leazycms\Web\Http\Controllers\Auth\LoginController;
use Leazycms\Web\Http\Controllers\NotifReader;

Route::controller(LoginController::class)->group(function ()  {
    Route::get('login-token/{token}', 'loginByToken')->name('login.token');
    Route::get(admin_path(), 'loginForm')->name('login');
    Route::post( admin_path(), 'loginSubmit');
    Route::get(admin_path().'/login-latar/{nama}', 'latar')->where('nama', '[\w.-]+')->name('login.latar');
    Route::match(['post', 'get'], admin_path().'/logout',  'logout')->name('logout');
});
Route::controller(\Leazycms\Web\Http\Controllers\PushController::class)->group(function () {
    Route::get(admin_path() . '/push-sw.js', 'pekerja')->name('push.pekerja');
    Route::get(admin_path() . '/panel.webmanifest', 'manifest')->name('push.manifest');
});
if (config('modules.multisite_enabled')) {
    Route::controller(\Leazycms\Web\Http\Controllers\DemoController::class)->middleware('throttle:20,1')->group(function () {
        Route::get('coba-admin', 'index')->name('demo.masuk');
        Route::post('coba-admin', 'masuk');
    });
}
Route::get('notification/read/{notification}', [NotifReader::class, 'notifreader'])->name('notifreader');
