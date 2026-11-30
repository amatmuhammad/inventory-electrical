<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Menu demo
    |--------------------------------------------------------------------------
    |
    | Item di sini hanya dimuat kalau routes/demo.php masih ada. Hapus file
    | ini bersama routes/demo.php kalau project tidak butuh halaman contoh.
    |
    */

    'items' => [
        [
            'type' => 'link',
            'label' => 'Analytics',
            'route' => 'analytics',
            'icon' => 'chart-histogram',
        ],
        [
            'type' => 'link',
            'label' => 'Ecommerce',
            'route' => 'ecommerce',
            'icon' => 'shopping-bag',
        ],
        [
            'type' => 'link',
            'label' => 'CRM',
            'route' => 'crm',
            'icon' => 'phone',
        ],
        [
            'type' => 'link',
            'label' => 'Finance',
            'route' => 'finance',
            'icon' => 'brand-mastercard',
        ],
        [
            'type' => 'link',
            'label' => 'Blog',
            'route' => 'blog',
            'icon' => 'news',
        ],
        [
            'type' => 'link',
            'label' => 'File',
            'route' => 'file',
            'icon' => 'file-text',
        ],

        [
            'type' => 'heading',
            'label' => 'Apps',
        ],
        [
            'type' => 'link',
            'label' => 'Calendar',
            'route' => 'apps.calendar',
            'icon' => 'calendar',
        ],
        [
            'type' => 'link',
            'label' => 'Chat',
            'route' => 'apps.chat',
            'icon' => 'message-dots',
        ],
        [
            'type' => 'link',
            'label' => 'Kanban',
            'route' => 'apps.kanban',
            'icon' => 'brand-trello',
        ],

        [
            'type' => 'heading',
            'label' => 'Pages',
        ],
        [
            'type' => 'link',
            'label' => 'Blank',
            'route' => 'blank',
            'icon' => 'file',
        ],
        [
            'type' => 'link',
            'label' => '404 Error',
            'route' => '404',
            'icon' => 'error-404',
        ],
    ],

];
