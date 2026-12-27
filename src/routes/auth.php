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
Route::get('notification/read/{notification}', [NotifReader::class, 'notifreader'])->name('notifreader');
