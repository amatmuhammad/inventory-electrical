<?php

namespace App\Enums;

enum BorrowStatusEnum: string
{
    case BORROWED = 'BORROWED';
    case RETURNED = 'RETURNED';
    case OVERDUE = 'OVERDUE';

    public function label(): string
    {
        return match ($this) {
            self::BORROWED => 'Dipinjam',
            self::RETURNED => 'Dikembalikan',
            self::OVERDUE => 'Terlambat',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::BORROWED => 'info',
            self::RETURNED => 'success',
            self::OVERDUE => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::BORROWED => 'clock',
            self::RETURNED => 'circle-check',
            self::OVERDUE => 'alert-triangle',
        };
    }

    /**
     * @return array<int, string>
     */
    public static function activeValues(): array
    {
        return [self::BORROWED->value, self::OVERDUE->value];
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])
            ->all();
    }
}
