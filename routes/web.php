<?php



require __DIR__.'/core.php';

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
