<?php

namespace App\Support;

class Dasher
{
    /**
     * Nama route halaman utama. Dipakai route, sidebar, topbar, dan auth.
     */
    public static function homeRoute(): string
    {
        return (string) config('dasher.home.route', 'dashboard');
    }

    /**
     * URL absolut halaman utama.
     */
    public static function homeUrl(): string
    {
        return route(static::homeRoute());
    }
}
