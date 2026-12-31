<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminCatalogController;
use App\Http\Controllers\AdminCatalogPhotoReviewController;
use App\Http\Controllers\AdminCategoryController;
use App\Http\Controllers\AdminComplaintController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminInsightsController;
use App\Http\Controllers\AdminPartnerController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BinoAiController;
use App\Http\Controllers\CatalogImageController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\PartnerApplicationController;
use App\Http\Controllers\PartnerEmailVerificationController;
use App\Http\Controllers\PartnerProductController;
use App\Http\Controllers\PartnerSettingsController;
use App\Http\Controllers\PartnerWorkspaceController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\SiteContactController;
use App\Http\Controllers\UmkmController;
use App\Http\Controllers\VisitorComplaintController;
use App\Http\Controllers\VisitorReviewController;
use App\Http\Middleware\EnsurePartnerRegistrationAvailable;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\ThrottlePartnerEmailVerification;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/kategori', CategoryController::class)->name('kategori.index');
Route::get('/bino-ai', BinoAiController::class)->middleware('cache.headers:private;no_store')->name('bino-ai.index');
Route::post('/bino-ai/pesan', [BinoAiController::class, 'ask'])
    ->middleware(['cache.headers:private;no_store', 'throttle:bino-chat'])->name('bino-ai.ask');
Route::post('/bino-ai/reset', [BinoAiController::class, 'reset'])
    ->middleware(['cache.headers:private;no_store', 'throttle:10,1,bino-reset'])->name('bino-ai.reset');
Route::get('/wisata', [DestinationController::class, 'index'])->name('wisata.index');
Route::get('/wisata/{slug}', [DestinationController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('wisata.show');
Route::get('/tentang', [SiteContactController::class, 'about'])->middleware('cache.headers:private;no_store')->name('about.index');
Route::post('/tentang/pengaduan', [VisitorComplaintController::class, 'store'])
    ->middleware(['cache.headers:private;no_store', 'throttle:about-complaints'])->name('about.complaints.store');
Route::view('/syarat-ketentuan-mitra', 'legal.partner-terms')->middleware('cache.headers:private;no_store')->name('legal.partner-terms');
Route::view('/kebijakan-privasi', 'legal.privacy')->middleware('cache.headers:private;no_store')->name('legal.privacy');
Route::get('/umkm', [UmkmController::class, 'index'])->name('umkm.index');
Route::get('/umkm/{slug}', [UmkmController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('umkm.show');
foreach (['wisata', 'umkm'] as $reviewType) {
    Route::post($reviewType.'/{slug}/ulasan', [VisitorReviewController::class, 'store'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->defaults('reviewType', $reviewType)
        ->middleware('throttle:visitor-reviews')->name($reviewType.'.reviews.store');
}
Route::get('/media/katalog/{collection}/{image}', [CatalogImageController::class, 'show'])
    ->whereIn('collection', ['wisata', 'umkm'])->whereNumber('image')->name('catalog-image.show');
Route::get('/media/produk/{product}', [PartnerProductController::class, 'publicPhoto'])
    ->whereNumber('product')->name('product-image.show');
Route::middleware('guest:web')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::controller(PasswordResetController::class)->middleware('cache.headers:private;no_store')->group(function (): void {
        Route::get('/lupa-kata-sandi', 'requestForm')->name('password.request');
        Route::post('/lupa-kata-sandi', 'sendLink')->middleware('throttle:5,1,recovery-mail')->name('password.email');
        Route::get('/atur-ulang-kata-sandi', 'resetForm')->name('password.reset');
        Route::post('/atur-ulang-kata-sandi', 'update')->middleware('throttle:10,1,recovery-save')->name('password.update');
    });
    Route::view('/admin/login', 'auth.login', ['admin' => true])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.store');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth:web')->group(function (): void {
    Route::resource('mahasiswa', MahasiswaController::class)->except('show')
        ->middleware([RequireRole::class.':admin', 'cache.headers:private;no_store']);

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

    Route::get('/akun', AccountController::class)->middleware('cache.headers:private;no_store')->name('account');
    Route::prefix('admin')->name('admin.')->middleware([RequireRole::class.':admin', 'cache.headers:private;no_store'])
        ->where(['record' => '[0-9]+', 'category' => '[0-9]+', 'image' => '[0-9]+'])
        ->group(function (): void {
            Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
            Route::resource('wisata', AdminCatalogController::class)->names('destinations')->parameters(['wisata' => 'record']);
            Route::resource('umkm', AdminCatalogController::class)->names('umkms')->parameters(['umkm' => 'record']);
            Route::resource('kategori', AdminCategoryController::class)->names('categories')->parameters(['kategori' => 'category']);

            Route::prefix('review-foto')->name('catalog-photo-reviews.')->group(function (): void {
                Route::get('/', [AdminCatalogPhotoReviewController::class, 'index'])->name('index');
                Route::get('/{review}', [AdminCatalogPhotoReviewController::class, 'show'])->whereNumber('review')->name('show');
                Route::get('/{review}/preview', [AdminCatalogPhotoReviewController::class, 'preview'])->whereNumber('review')->name('preview');
                Route::post('/{review}/setujui', [AdminCatalogPhotoReviewController::class, 'approve'])->whereNumber('review')->name('approve');
                Route::post('/{review}/tarik', [AdminCatalogPhotoReviewController::class, 'withdraw'])->whereNumber('review')->name('withdraw');
            });

            Route::get('/mitra', [AdminPartnerController::class, 'index'])->name('partners.index');
            Route::get('/mitra/{application}', [AdminPartnerController::class, 'show'])->whereNumber('application')->name('partners.show');
            Route::post('/mitra/{application}/{decision}', [AdminPartnerController::class, 'decide'])
                ->whereNumber('application')->whereIn('decision', ['approve', 'reject', 'suspend'])->name('partners.decide');
            Route::get('/ulasan', [AdminReviewController::class, 'index'])->name('reviews.index');
            Route::get('/ulasan/{review}', [AdminReviewController::class, 'show'])->whereNumber('review')->name('reviews.show');
            Route::post('/ulasan/{review}/{decision}', [AdminReviewController::class, 'decide'])
                ->whereNumber('review')->whereIn('decision', ['approve', 'reject'])->name('reviews.decide');
            Route::get('/bino-ai', [AdminInsightsController::class, 'bino'])->name('bino.index');
            Route::post('/bino-ai/periksa', [AdminInsightsController::class, 'probeBino'])
                ->middleware('throttle:3,5,bino-probe')->name('bino.probe');
            Route::post('/bino-ai/quick-prompt', [AdminInsightsController::class, 'storeQuickPrompt'])
                ->name('bino.quick-prompt.store');
            Route::get('/laporan/pengaduan', [AdminComplaintController::class, 'index'])->name('complaints.index');
            Route::patch('/laporan/pengaduan/{complaint}', [AdminComplaintController::class, 'update'])
                ->whereNumber('complaint')->name('complaints.update');
            Route::get('/pengaturan/kontak', [SiteContactController::class, 'edit'])->name('settings.contacts');
            Route::patch('/pengaturan/kontak', [SiteContactController::class, 'update'])->name('settings.contacts.update');
            Route::get('/laporan', [AdminReportController::class, 'index'])->name('reports.index');
            Route::get('/laporan/ekspor', [AdminReportController::class, 'export'])
                ->middleware('throttle:6,1,admin-report-exports')->name('reports.export');
            Route::get('/pengaturan', [AdminSettingsController::class, 'edit'])->name('settings.edit');
            Route::patch('/pengaturan', [AdminSettingsController::class, 'update'])->name('settings.update');
            Route::patch('/pengaturan/kata-sandi', [AdminSettingsController::class, 'password'])
                ->middleware('throttle:5,1,admin-password')->name('settings.password');
            Route::post('/pengaturan/foto', [AdminSettingsController::class, 'updatePhoto'])->name('settings.photo.update');
            Route::get('/pengaturan/foto', [AdminSettingsController::class, 'photo'])->name('settings.photo');

            foreach (['wisata' => 'destinations', 'umkm' => 'umkms'] as $path => $name) {
                Route::get($path.'/{record}/foto/{image}', [AdminCatalogController::class, 'photo'])->name($name.'.photo');
                Route::delete($path.'/{record}/foto/{image}', [AdminCatalogController::class, 'destroyPhoto'])->name($name.'.photo.destroy');
            }
        });
    Route::prefix('mitra')->name('mitra.')->middleware([RequireRole::class.':mitra', 'cache.headers:private;no_store'])
        ->where(['business' => '[0-9]+', 'product' => '[0-9]+', 'image' => '[0-9]+'])
        ->group(function (): void {
            Route::get('/dashboard', [PartnerWorkspaceController::class, 'dashboard'])->name('dashboard');
            Route::get('/profil-usaha', [PartnerWorkspaceController::class, 'profile'])->name('profile.edit');
            Route::patch('/profil-usaha/{business}', [PartnerWorkspaceController::class, 'update'])->name('profile.update');
            Route::get('/profil-usaha/{business}/foto/{image}', [PartnerWorkspaceController::class, 'photo'])->name('profile.photo');
            Route::post('/profil-usaha/{business}/foto', [PartnerWorkspaceController::class, 'storePhoto'])->name('profile.photo.store');
            Route::post('/profil-usaha/{business}/foto/{image}/sampul', [PartnerWorkspaceController::class, 'cover'])->name('profile.photo.cover');
            Route::delete('/profil-usaha/{business}/foto/{image}', [PartnerWorkspaceController::class, 'destroyPhoto'])->name('profile.photo.destroy');
            Route::get('/produk', [PartnerProductController::class, 'index'])->name('products.index');
            Route::get('/produk/{business}/tambah', [PartnerProductController::class, 'create'])->name('products.create');
            Route::post('/produk/{business}', [PartnerProductController::class, 'store'])->name('products.store');
            Route::get('/produk/{business}/{product}/edit', [PartnerProductController::class, 'edit'])->name('products.edit');
            Route::patch('/produk/{business}/{product}', [PartnerProductController::class, 'update'])->name('products.update');
            Route::delete('/produk/{business}/{product}', [PartnerProductController::class, 'destroy'])->name('products.destroy');
            Route::delete('/produk/{business}/{product}/sampah', [PartnerProductController::class, 'trash'])
                ->whereNumber(['business', 'product'])->name('products.trash');
            Route::patch('/produk/{business}/{product}/pulihkan', [PartnerProductController::class, 'restore'])
                ->whereNumber(['business', 'product'])->name('products.restore');
            Route::get('/produk/{business}/{product}/foto', [PartnerProductController::class, 'photo'])->name('products.photo');
            Route::get('/ulasan', [PartnerWorkspaceController::class, 'reviews'])->name('reviews.index');
            Route::get('/pengaturan', [PartnerSettingsController::class, 'edit'])->name('settings.edit');
            Route::patch('/pengaturan', [PartnerSettingsController::class, 'update'])->name('settings.update');
            Route::patch('/pengaturan/kata-sandi', [PartnerSettingsController::class, 'password'])
                ->middleware('throttle:5,1,partner-password')->name('settings.password');
            Route::post('/pengaturan/foto-profil', [PartnerSettingsController::class, 'updatePhoto'])->name('settings.photo.update');
            Route::get('/pengaturan/foto-profil', [PartnerSettingsController::class, 'photo'])->name('settings.photo');
            Route::delete('/pengaturan/foto-profil', [PartnerSettingsController::class, 'destroyPhoto'])->name('settings.photo.destroy');
            Route::get('/bantuan', [PartnerWorkspaceController::class, 'help'])->name('help');
            Route::post('/bantuan/pengaduan', [PartnerWorkspaceController::class, 'storeHelpComplaint'])
                ->middleware('throttle:about-complaints')->name('help.complaints.store');
        });
});

Route::get('/daftar-mitra', [PartnerApplicationController::class, 'create'])->name('partner-applications.create');
Route::post('/daftar-mitra', [PartnerApplicationController::class, 'store'])
    ->middleware([EnsurePartnerRegistrationAvailable::class, 'throttle:5,1,partner-registration'])->name('partner-applications.store');
