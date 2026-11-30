<?php

use App\Support\Dasher;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Redirect root ke halaman utama
|--------------------------------------------------------------------------
*/

if (config('dasher.home.redirect_root', true)) {
    Route::get('/', fn () => redirect()->to(Dasher::homeUrl()));
}

/*
|--------------------------------------------------------------------------
| Aplikasi E-Inventory
|--------------------------------------------------------------------------
*/

require __DIR__.'/app.php';

/*
|--------------------------------------------------------------------------
| Route demo template
|--------------------------------------------------------------------------
|
| Semua halaman contoh template dimatikan agar navigasi fokus ke modul
| E-Inventory. File routes/demo.php tetap tersimpan sebagai referensi.
|
*/
