<?php

namespace App\Enums;

enum ReturnConditionEnum: string
{
    case GOOD = 'GOOD';
    case DAMAGED = 'DAMAGED';
    case LOST = 'LOST';

    public function label(): string
    {
        return match ($this) {
            self::GOOD => 'Baik',
            self::DAMAGED => 'Rusak',
            self::LOST => 'Hilang',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::GOOD => 'Stok otomatis dikembalikan ke alat tersedia.',
            self::DAMAGED => 'Alat perlu maintenance; stok tersedia tidak ditambah.',
            self::LOST => 'Alat hilang; stok tersedia tidak ditambah.',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::GOOD => 'success',
            self::DAMAGED => 'warning',
            self::LOST => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $condition): array => [$condition->value => $condition->label()])
            ->all();
    }
}
