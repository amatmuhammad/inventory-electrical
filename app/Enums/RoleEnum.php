<?php

namespace App\Enums;

enum RoleEnum: string
{
    case SUPER_ADMIN = 'super_admin';
    case KADIV_ELEKTRIKAL = 'kadiv_elektrikal';
    case KADIV_GUDANG = 'kadiv_gudang';
    case STAF_GUDANG = 'staf_gudang';
    case TEKNISI = 'teknisi';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin (IT)',
            self::KADIV_ELEKTRIKAL => 'Kepala Divisi Elektrikal',
            self::KADIV_GUDANG => 'Kepala Divisi Gudang',
            self::STAF_GUDANG => 'Staf Gudang',
            self::TEKNISI => 'Teknisi / Staf Elektrikal',
        };
    }

    public function defaultDivision(): DivisionEnum
    {
        return match ($this) {
            self::KADIV_ELEKTRIKAL => DivisionEnum::ELEKTRIKAL,
            self::KADIV_GUDANG, self::STAF_GUDANG => DivisionEnum::GUDANG,
            self::TEKNISI => DivisionEnum::ELEKTRIKAL,
            self::SUPER_ADMIN => DivisionEnum::UMUM,
        };
    }

    public function requiresTwoFactor(): bool
    {
        return in_array($this, [self::SUPER_ADMIN, self::KADIV_ELEKTRIKAL, self::KADIV_GUDANG], true);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $role): array => [$role->value => $role->label()])
            ->all();
    }
}
