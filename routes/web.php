<?php

use App\Http\Controllers\MahasiswaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::resource('mahasiswa', MahasiswaController::class)->except('show');
