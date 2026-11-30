<?php

namespace App\Exports;

use App\Models\BorrowTransaction;
use App\Reports\ReportQueries;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BorrowsExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping
{
    public function __construct(
        private readonly CarbonInterface $from,
        private readonly CarbonInterface $to,
    ) {}

    public function query(): Builder
    {
        return ReportQueries::borrows($this->from, $this->to);
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'Kode Alat',
            'Nama Alat',
            'Peminjam',
            'Divisi',
            'Jumlah',
            'Lokasi / Keperluan',
            'Tanggal Pinjam',
            'Batas Kembali',
            'Tanggal Kembali',
            'Status',
            'Kondisi Kembali',
        ];
    }

    /**
     * @param  BorrowTransaction  $borrow
     * @return array<int, string|int|null>
     */
    public function map($borrow): array
    {
        return [
            $borrow->tool?->tool_code,
            $borrow->tool?->tool_name,
            $borrow->borrower?->name,
            $borrow->borrower?->division()->label(),
            $borrow->quantity,
            $borrow->purpose_location,
            $borrow->borrowed_at?->format('d/m/Y H:i'),
            $borrow->return_due_at?->format('d/m/Y H:i'),
            $borrow->returned_at?->format('d/m/Y H:i'),
            $borrow->effectiveStatus()->label(),
            $borrow->return_condition?->label(),
        ];
    }
}
