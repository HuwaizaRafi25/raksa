<?php

use Illuminate\Support\Facades\Route;

// RAKSA tidak memerlukan autentikasi pengguna atau database untuk merender halaman.
Route::view('/', 'pages.home')->name('home');
Route::view('/paspor-siaga', 'pages.paspor-siaga')->name('paspor-siaga');
Route::view('/cek-fakta', 'pages.cek-fakta')->name('cek-fakta');
Route::view('/edukasi', 'pages.edukasi')->name('edukasi');
