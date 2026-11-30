<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

class Navigation
{
    /**
     * Semua item navigasi, termasuk heading dan item demo.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function items(): array
    {
        $items = [];

        $homeRoute = Dasher::homeRoute();

        if (Route::has($homeRoute)) {
            $items[] = [
                'type' => 'link',
                'label' => config('dasher.home.label', 'Dashboard'),
                'route' => $homeRoute,
                'icon' => config('dasher.home.icon', 'layout-dashboard'),
            ];
        }

        $items = array_merge($items, (array) config('navigation.items', []));

        $user = auth()->user();

        return array_values(array_filter($items, function (array $item) use ($user): bool {
            $permission = $item['permission'] ?? null;

            if (! $permission) {
                return true;
            }

            return $user?->can($permission) ?? false;
        }));
    }

    /**
     * Hanya item yang berupa link dan memiliki route.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function links(): array
    {
        return array_values(array_filter(
            static::items(),
            fn (array $item): bool => ($item['type'] ?? 'link') === 'link' && isset($item['route'])
        ));
    }

    /**
     * Cek apakah item navigasi sedang aktif.
     *
     * @param  array<string, mixed>  $item
     */
    public static function isActive(array $item): bool
    {
        $patterns = $item['active'] ?? [$item['route'] ?? null];

        $patterns = array_values(array_filter((array) $patterns));

        if ($patterns === []) {
            return false;
        }

        return request()->routeIs(...$patterns);
    }
}
