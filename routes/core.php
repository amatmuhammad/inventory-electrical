<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Support\Dasher;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

/*
|--------------------------------------------------------------------------
| Logout
|--------------------------------------------------------------------------
*/

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| Redirect root ke halaman utama
|--------------------------------------------------------------------------
|
| Set DASHER_REDIRECT_ROOT=false (atau dasher.home.redirect_root => false)
| kalau project punya landing page sendiri di "/". Route ini tidak
| didaftarkan sama sekali saat dimatikan, jadi route "/" milik project
| tetap dipakai.
|
*/

if (config('dasher.home.redirect_root', true)) {
    Route::get('/', fn () => redirect()->to(Dasher::homeUrl()));
}

/*
|--------------------------------------------------------------------------
| Halaman utama
|--------------------------------------------------------------------------
|
| Path dan nama route bisa diubah lewat config/dasher.php atau env
| DASHER_HOME_PATH / DASHER_HOME_ROUTE.
|
*/

Route::middleware('auth')->group(function () {
    Route::view(
        config('dasher.home.path', 'dashboard'),
        config('dasher.home.view', 'dashboard.index')
    )->name(config('dasher.home.route', 'dashboard'));
});

/*
|--------------------------------------------------------------------------
| Route demo
|--------------------------------------------------------------------------
|
| Dimuat hanya kalau routes/demo.php masih ada. Hapus file itu untuk
| membuang semua halaman contoh (analytics, ecommerce, apps/*, dst).
|
*/

if (is_file(__DIR__.'/demo.php')) {
    require __DIR__.'/demo.php';
}
