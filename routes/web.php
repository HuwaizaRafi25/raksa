<?php

use App\Http\Controllers\FactCheckPageController;
use App\Http\Controllers\PvmbgTileController;
use App\Http\Controllers\ReportPageController;
use App\Http\Controllers\VolcanoPageController;
use Illuminate\Support\Facades\Route;

// Semua halaman terbuka tanpa akun.
Route::view('/', 'pages.home')->name('home');
Route::get('/laporan', [ReportPageController::class, 'index'])->name('laporan');
Route::get('/laporan/{id}', [ReportPageController::class, 'show'])->whereUuid('id')->name('laporan.show');
Route::get('/gunung-api', [VolcanoPageController::class, 'index'])->name('gunung-api');
Route::get('/gunung-api/{code}', [VolcanoPageController::class, 'show'])->where('code', '[A-Za-z0-9_-]{2,10}')->name('gunung-api.show');
Route::view('/simulasi', 'pages.simulasi')->name('simulasi');

Route::view('/paspor-siaga', 'pages.paspor-siaga')->name('paspor-siaga');
Route::get('/cek-fakta', FactCheckPageController::class)->name('cek-fakta');
Route::view('/edukasi', 'pages.edukasi')->name('edukasi');
Route::view('/tentang', 'pages.tentang')->name('tentang');
Route::view('/privasi', 'pages.privasi')->name('privasi');

// Tanpa sesi dan cookie: satu layar peta meminta puluhan ubin sekaligus.
Route::get('/peta/{layer}/{z}/{x}/{y}.png', [PvmbgTileController::class, 'show'])
    ->where('layer', '[a-z-]{3,20}')
    ->whereNumber(['z', 'x', 'y'])
    ->withoutMiddleware('web')
    ->name('peta.ubin');
