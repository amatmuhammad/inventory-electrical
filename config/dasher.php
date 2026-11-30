<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Dasher Core
    |--------------------------------------------------------------------------
    |
    | Konfigurasi identitas aplikasi. Ubah nilai di sini atau lewat .env
    | tanpa perlu menyentuh layout.
    |
    */

    'version' => '1.0.0',

    'brand' => [
        'name' => env('APP_NAME', 'Dasher'),
        'logo' => 'assets/images/brand/logo/logo-icon.svg',
        'favicon' => 'assets/images/favicon/favicon-32x32.png',
    ],

    'footer' => [
        'text' => env('APP_NAME', 'Dasher'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Halaman utama
    |--------------------------------------------------------------------------
    |
    | route          : nama route halaman utama (dipakai setelah login, logo
    |                  sidebar, topbar, dan komponen error)
    | path           : URI halaman utama
    | view           : view yang dirender
    | label / icon   : item pertama di sidebar
    | redirect_root  : redirect "/" ke halaman utama. Set false kalau project
    |                  punya landing page sendiri.
    |
    */

    'home' => [
        'route' => env('DASHER_HOME_ROUTE', 'dashboard'),
        'path' => env('DASHER_HOME_PATH', 'dashboard'),
        'view' => 'dashboard.index',
        'label' => 'Dashboard',
        'icon' => 'layout-dashboard',
        'redirect_root' => env('DASHER_REDIRECT_ROOT', true),
    ],

];
