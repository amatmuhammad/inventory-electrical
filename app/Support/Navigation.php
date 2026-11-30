<?php

namespace App\Support;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Support\Facades\Route;

class Navigation
{
    /**
     * Semua item navigasi yang dapat diakses pengguna.
     *
     * Heading tanpa link di bawahnya akan dibuang.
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

        $visible = [];

        foreach ($items as $item) {
            if (static::canSee($item, $user)) {
                $visible[] = $item;
            }
        }

        return static::withoutEmptyHeadings($visible);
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
        $patterns = $item['active'] ?? [];

        if ($patterns === [] && isset($item['route'])) {
            $patterns = [$item['route']];
        }

        $patterns = array_values(array_filter((array) $patterns));

        return $patterns !== [] && request()->routeIs(...$patterns);
    }

    /**
     * Apakah pengguna boleh melihat item tersebut.
     *
     * @param  array<string, mixed>  $item
     */
    protected static function canSee(array $item, ?Authorizable $user): bool
    {
        $permission = $item['permission'] ?? null;

        if (! $permission) {
            return true;
        }

        return $user?->can($permission) ?? false;
    }

    /**
     * Buang heading yang tidak diikuti link apa pun.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array<int, array<string, mixed>>
     */
    protected static function withoutEmptyHeadings(array $items): array
    {
        $result = [];
        $pendingHeading = null;

        foreach ($items as $item) {
            if (($item['type'] ?? 'link') === 'heading') {
                $pendingHeading = $item;

                continue;
            }

            if ($pendingHeading !== null) {
                $result[] = $pendingHeading;
                $pendingHeading = null;
            }

            $result[] = $item;
        }

        return $result;
    }
}
