<?php

namespace App\Support;

use Illuminate\Http\Request;

final class PerPage
{
    /**
     * Pilihan jumlah data per halaman yang didukung.
     *
     * @var array<int, int>
     */
    public const OPTIONS = [10, 12, 15, 20, 25, 50, 100];

    /**
     * Ambil jumlah data per halaman dari request dengan validasi pilihan.
     */
    public static function resolve(Request $request, int $default): int
    {
        $value = $request->integer('per_page', $default);

        return in_array($value, self::OPTIONS, true) ? $value : $default;
    }
}
