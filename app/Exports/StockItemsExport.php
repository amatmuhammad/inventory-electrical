<?php

namespace App\Exports;

use App\Models\ContainerItem;
use App\Reports\ReportQueries;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class StockItemsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(private readonly CarbonInterface $to) {}

    public function query(): Builder
    {
        return ReportQueries::stock($this->to);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Kode SKU',
            'Nama Barang',
            'Kategori',
            'Kontainer',
            'Lokasi Rak',
            'Qty Awal',
            'Stok Saat Ini',
            'Satuan',
            'Kondisi',
        ];
    }

    /**
     * @param  ContainerItem  $item
     * @return array<int, string|int|null>
     */
    public function map($item): array
    {
        return [
            $item->sku_code,
            $item->item_name,
            $item->category,
            $item->container?->container_number,
            $item->rack_location,
            $item->quantity_initial,
            $item->quantity_current,
            $item->unit,
            $item->condition_note,
        ];
    }
}
