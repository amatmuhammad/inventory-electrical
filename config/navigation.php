<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sidebar Navigation
    |--------------------------------------------------------------------------
    |
    | Item halaman utama dibuat otomatis dari config/dasher.php (key "home"),
    | jadi tidak perlu didaftarkan di sini.
    |
    | Setiap item dengan type "link" akan ditampilkan di sidebar dan search
    | modal. Item dengan type "heading" hanya menjadi pemisah grup.
    |
    | route  : nama route Laravel
    | icon   : nama ikon Tabler tanpa prefix "ti-"
    | active : opsional, pola route tambahan untuk status aktif
    |
    | Menu demo (analytics, ecommerce, apps/*, dst) ada di
    | config/navigation_demo.php dan hanya dimuat selama routes/demo.php ada.
    |
    */

    'items' => [
        // [
        //     'type' => 'link',
        //     'label' => 'Laporan',
        //     'route' => 'laporan',
        //     'icon' => 'report',
        // ],
        //
        // [
        //     'type' => 'heading',
        //     'label' => 'Laporan',
        // ],
    ],

];
