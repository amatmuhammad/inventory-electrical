<?php

namespace App\Enums;

enum ToolStatusEnum: string
{
    case AVAILABLE = 'AVAILABLE';
    case MAINTENANCE = 'MAINTENANCE';
    case RETIRED = 'RETIRED';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Tersedia',
            self::MAINTENANCE => 'Perlu Kalibrasi / Maintenance',
            self::RETIRED => 'Rusak / Pensiun',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Tersedia',
            self::MAINTENANCE => 'Maintenance',
            self::RETIRED => 'Rusak',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::AVAILABLE => 'success',
            self::MAINTENANCE => 'warning',
            self::RETIRED => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::AVAILABLE => 'circle-check',
            self::MAINTENANCE => 'tools',
            self::RETIRED => 'circle-x',
        };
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
