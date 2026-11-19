<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\UmkmController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/kategori', CategoryController::class)->name('kategori.index');
Route::view('/bino-ai', 'bino-ai.index')->name('bino-ai.index');
Route::get('/wisata', [DestinationController::class, 'index'])->name('wisata.index');
Route::get('/wisata/{slug}', [DestinationController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('wisata.show');
Route::view('/tentang', 'about.index')->middleware('cache.headers:private;no_store')->name('about.index');
Route::get('/umkm', [UmkmController::class, 'index'])->name('umkm.index');
Route::get('/umkm/{slug}', [UmkmController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('umkm.show');
Route::resource('mahasiswa', MahasiswaController::class)->except('show');
