<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Route demo
|--------------------------------------------------------------------------
|
| File ini sengaja dipisah dari routes/core.php supaya project bisa
| menghapus halaman contoh tanpa menyentuh route inti.
|
| Hapus file ini (dan config/navigation_demo.php) kalau tidak butuh
| halaman demo. routes/core.php akan otomatis berhenti memuatnya.
|
*/

Route::middleware('auth')->group(function () {
    Route::view('analytics', 'dashboard.analytics')->name('analytics');
    Route::view('ecommerce', 'dashboard.ecommerce')->name('ecommerce');
    Route::view('crm', 'dashboard.crm')->name('crm');
    Route::view('finance', 'dashboard.finance')->name('finance');
    Route::view('blog', 'dashboard.blog')->name('blog');
    Route::view('file', 'dashboard.file')->name('file');

    Route::view('apps/calendar', 'apps.calendar')->name('apps.calendar');
    Route::view('apps/chat', 'apps.chat')->name('apps.chat');
    Route::view('apps/kanban', 'apps.kanban')->name('apps.kanban');

    Route::view('blank', 'pages.blank')->name('blank');
});

// Preview halaman 404. Laravel otomatis memakai resources/views/errors/404.blade.php.
Route::get('404', fn () => abort(404))->name('404');
