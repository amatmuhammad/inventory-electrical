<?php

namespace App\Enums;

enum DivisionEnum: string
{
    case ELEKTRIKAL = 'ELEKTRIKAL';
    case GUDANG = 'GUDANG';
    case UMUM = 'UMUM';

    public function label(): string
    {
        return match ($this) {
            self::ELEKTRIKAL => 'Elektrikal',
            self::GUDANG => 'Gudang',
            self::UMUM => 'Umum',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::ELEKTRIKAL => 'warning',
            self::GUDANG => 'success',
            self::UMUM => 'secondary',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::ELEKTRIKAL => 'bolt',
            self::GUDANG => 'building-warehouse',
            self::UMUM => 'users',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $division): array => [$division->value => $division->label()])
            ->all();
    }
}
