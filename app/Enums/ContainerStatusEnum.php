<?php

namespace App\Enums;

enum ContainerStatusEnum: string
{
    case DRAFT = 'DRAFT';
    case VERIFIED = 'VERIFIED';
    case COMPLETED = 'COMPLETED';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'Draft',
            self::VERIFIED => 'Terverifikasi',
            self::COMPLETED => 'Selesai',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::DRAFT => 'secondary',
            self::VERIFIED => 'info',
            self::COMPLETED => 'success',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::DRAFT => 'file-pencil',
            self::VERIFIED => 'circle-check',
            self::COMPLETED => 'circle-check-filled',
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
