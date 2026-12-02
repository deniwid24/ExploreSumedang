<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BinoAiController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\PartnerApplicationController;
use App\Http\Controllers\PartnerEmailVerificationController;
use App\Http\Controllers\UmkmController;
use App\Http\Middleware\EnsurePartnerRegistrationAvailable;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\ThrottlePartnerEmailVerification;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/kategori', CategoryController::class)->name('kategori.index');
Route::get('/bino-ai', BinoAiController::class)->middleware('cache.headers:private;no_store')->name('bino-ai.index');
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

Route::middleware('guest:web')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::view('/admin/login', 'auth.login', ['admin' => true])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.store');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth:web')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::prefix('verifikasi-email')->name('partner-email-verification.')->group(function (): void {
        Route::get('/cek-email', [PartnerEmailVerificationController::class, 'check'])->name('check');
        Route::get('/', [PartnerEmailVerificationController::class, 'show'])->name('show');
        Route::post('/', [PartnerEmailVerificationController::class, 'store'])
            ->middleware(ThrottlePartnerEmailVerification::class)->name('store');
        Route::post('/kirim-ulang', [PartnerEmailVerificationController::class, 'resend'])->name('resend');
        Route::post('/cek-email/kirim-ulang', [PartnerEmailVerificationController::class, 'resend'])->name('check.resend');
    });

    Route::view('/akun', 'auth.dashboard', ['heading' => 'Akun saya'])
        ->middleware(RequireRole::class.':user')->name('account');
    Route::view('/admin/dashboard', 'auth.dashboard', ['heading' => 'Dashboard admin'])
        ->middleware(RequireRole::class.':admin')->name('admin.dashboard');
    Route::view('/mitra/dashboard', 'auth.dashboard', ['heading' => 'Dashboard mitra'])
        ->middleware(RequireRole::class.':mitra')->name('mitra.dashboard');
});

Route::middleware(EnsurePartnerRegistrationAvailable::class)->name('partner-applications.')->group(function (): void {
    Route::get('/daftar-mitra', [PartnerApplicationController::class, 'create'])->name('create');
    Route::post('/daftar-mitra', [PartnerApplicationController::class, 'store'])
        ->middleware('throttle:5,1,partner-registration')->name('store');
});
