<?php

namespace App\Enums;

enum StockMutationTypeEnum: string
{
    case IN = 'IN';
    case OUT = 'OUT';
    case ADJUSTMENT = 'ADJUSTMENT';

    public function label(): string
    {
        return match ($this) {
            self::IN => 'Barang Masuk',
            self::OUT => 'Barang Keluar',
            self::ADJUSTMENT => 'Penyesuaian Stok',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::IN => 'Masuk',
            self::OUT => 'Keluar',
            self::ADJUSTMENT => 'Penyesuaian',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::IN => 'success',
            self::OUT => 'danger',
            self::ADJUSTMENT => 'warning',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::IN => 'arrow-down-circle',
            self::OUT => 'arrow-up-circle',
            self::ADJUSTMENT => 'adjustments-horizontal',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::IN => 'Menambah stok barang pada rak tujuan.',
            self::OUT => 'Mengurangi stok barang untuk kebutuhan operasional.',
            self::ADJUSTMENT => 'Menetapkan stok fisik terbaru hasil opname.',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])
            ->all();
    }
}
