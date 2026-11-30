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
    */

    'items' => [
        [
            'type' => 'heading',
            'label' => 'Operasional Gudang',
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
            'label' => 'Operasional Elektrikal',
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
            'label' => 'Keamanan & Audit',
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
    ],

];
