<?php

namespace App\Exports;

use App\Models\Container;
use App\Reports\ReportQueries;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ContainersExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly CarbonInterface $from,
        private readonly CarbonInterface $to,
    ) {}

    public function query(): Builder
    {
        return ReportQueries::containers($this->from, $this->to);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Nomor Kontainer',
            'Nomor Segel',
            'Tanggal Kedatangan',
            'Pemasok',
            'Nomor Surat Jalan',
            'Jumlah SKU',
            'Status',
            'Catatan',
        ];
    }

    /**
     * @param  Container  $container
     * @return array<int, string|int|null>
     */
    public function map($container): array
    {
        return [
            $container->container_number,
            $container->seal_number,
            $container->arrival_date?->format('d/m/Y'),
            $container->supplier_name,
            $container->delivery_note_number,
            $container->items_count,
            $container->status->label(),
            $container->notes,
        ];
    }
}
