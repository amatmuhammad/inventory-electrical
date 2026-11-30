<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Sidebar Navigation
    |--------------------------------------------------------------------------
    |
    | Item halaman utama dibuat otomatis dari config/dasher.php (key "home").
    | Setiap link bisa memiliki key "permission"; item otomatis disembunyikan
    | jika pengguna tidak memiliki izin tersebut.
    |
    | Tipe item yang didukung:
    | - heading : pemisah section menu dengan teks penjelas (opsional)
    | - link    : satu tautan menu
    |
    | Heading otomatis disembunyikan bila tidak ada link yang dapat diakses
    | di bawahnya.
    |
    */

    'items' => [
        [
            'type' => 'heading',
            'label' => 'Gudang',
            'description' => 'Inventaris kontainer, master barang, dan riwayat mutasi stok.',
        ],
        [
            'type' => 'link',
            'label' => 'Inventaris Kontainer',
            'route' => 'warehouse.containers.index',
            'icon' => 'container',
            'permission' => 'warehouse.view',
            'active' => ['warehouse.containers.*'],
        ],
        [
            'type' => 'link',
            'label' => 'Master Barang & Rak',
            'route' => 'warehouse.items.index',
            'icon' => 'packages',
            'permission' => 'warehouse.view',
            'active' => ['warehouse.items.*'],
        ],
        [
            'type' => 'link',
            'label' => 'Riwayat Mutasi',
            'route' => 'warehouse.mutations.index',
            'icon' => 'arrows-exchange',
            'permission' => 'warehouse.view',
            'active' => ['warehouse.mutations.*'],
        ],
        [
            'type' => 'heading',
            'label' => 'Elektrikal',
            'description' => 'Katalog alat listrik, peminjaman, dan pengembalian.',
        ],
        [
            'type' => 'link',
            'label' => 'Katalog Alat',
            'route' => 'electrical.tools.index',
            'icon' => 'tools',
            'permission' => 'electrical.view',
            'active' => ['electrical.tools.*'],
        ],
        [
            'type' => 'link',
            'label' => 'Alat Dipinjam',
            'route' => 'electrical.borrows.index',
            'icon' => 'users',
            'permission' => 'electrical.view',
            'active' => ['electrical.borrows.index'],
        ],
        [
            'type' => 'link',
            'label' => 'Peminjaman Saya',
            'route' => 'electrical.borrows.mine',
            'icon' => 'clock',
            'active' => ['electrical.borrows.mine'],
        ],
        [
            'type' => 'heading',
            'label' => 'Monitoring & Laporan',
            'description' => 'Rekap data stok dan ekspor laporan.',
        ],
        [
            'type' => 'link',
            'label' => 'Laporan & Ekspor',
            'route' => 'reports.index',
            'icon' => 'report-analytics',
            'permission' => 'reports.export',
            'active' => ['reports.*'],
        ],
        [
            'type' => 'heading',
            'label' => 'Keamanan & Akun',
            'description' => 'Keamanan akun, audit aktivitas, dan pengelolaan pengguna.',
        ],
        [
            'type' => 'link',
            'label' => 'Keamanan Akun',
            'route' => 'security.index',
            'icon' => 'shield-lock',
            'active' => ['security.index', 'security.logout-others', 'security.sessions.*'],
        ],
        [
            'type' => 'link',
            'label' => 'Audit Log',
            'route' => 'security.audit.index',
            'icon' => 'history',
            'permission' => 'audit.view',
            'active' => ['security.audit.*'],
        ],
        [
            'type' => 'link',
            'label' => 'Manajemen Pengguna',
            'route' => 'security.users.index',
            'icon' => 'users-group',
            'permission' => 'users.manage',
            'active' => ['security.users.*'],
        ],
        [
            'type' => 'link',
            'label' => 'Hak Akses & Permission',
            'route' => 'security.permissions.index',
            'icon' => 'lock-access',
            'permission' => 'permissions.manage',
            'active' => ['security.permissions.*'],
        ],
    ],

];
