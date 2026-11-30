<?php

namespace App\Services;

use App\Enums\DivisionEnum;
use App\Models\User;

class DivisionScope
{
    public const SESSION_KEY = 'division_scope';

    public const ALL = 'all';

    /**
     * Cakupan yang boleh dipilih pengguna.
     *
     * @return array<int, string>
     */
    public function allowed(User $user): array
    {
        if ($user->isSuperAdmin() || $user->isDivisionHead()) {
            return [self::ALL, DivisionEnum::GUDANG->value, DivisionEnum::ELEKTRIKAL->value];
        }

        $division = $user->division();

        return [$division === DivisionEnum::UMUM ? self::ALL : $division->value];
    }

    public function current(User $user): string
    {
        $scope = (string) session(self::SESSION_KEY, '');
        $allowed = $this->allowed($user);

        return in_array($scope, $allowed, true) ? $scope : $this->default($user);
    }

    public function default(User $user): string
    {
        $division = $user->division();

        return $division === DivisionEnum::UMUM ? self::ALL : $division->value;
    }

    public function includesWarehouse(User $user): bool
    {
        return in_array($this->current($user), [self::ALL, DivisionEnum::GUDANG->value], true);
    }

    public function includesElectrical(User $user): bool
    {
        return in_array($this->current($user), [self::ALL, DivisionEnum::ELEKTRIKAL->value], true);
    }

    public function label(string $scope): string
    {
        return match ($scope) {
            self::ALL => 'Semua Divisi',
            DivisionEnum::GUDANG->value => 'Gudang',
            DivisionEnum::ELEKTRIKAL->value => 'Elektrikal',
            default => ucfirst($scope),
        };
    }

    /**
     * @return array<string, string>
     */
    public function options(User $user): array
    {
        return collect($this->allowed($user))
            ->mapWithKeys(fn (string $scope): array => [$scope => $this->label($scope)])
            ->all();
    }
}
