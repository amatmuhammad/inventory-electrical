@extends('reports.pdf.layout')

@section('title', 'Laporan Stok Opname')

@section('content')
    <table class="summary">
        <tr>
            <td>
                <span class="label">Total SKU</span>
                <span class="value">{{ number_format($summary['total']) }}</span>
            </td>
            <td>
                <span class="label">Qty Awal</span>
                <span class="value">{{ number_format($summary['initial']) }}</span>
            </td>
            <td>
                <span class="label">Stok Saat Ini</span>
                <span class="value">{{ number_format($summary['current']) }}</span>
            </td>
            <td>
                <span class="label">Selisih</span>
                <span class="value">{{ number_format($summary['current'] - $summary['initial']) }}</span>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:14%">Kode SKU</th>
                <th style="width:26%">Nama Barang</th>
                <th style="width:12%">Kategori</th>
                <th style="width:16%">Kontainer</th>
                <th style="width:9%">Rak</th>
                <th style="width:7%" class="right">Awal</th>
                <th style="width:7%" class="right">Sisa</th>
                <th style="width:5%">Satuan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="mono">{{ $item->sku_code }}</td>
                    <td>{{ $item->item_name }}</td>
                    <td>{{ $item->category ?: '-' }}</td>
                    <td class="mono">{{ $item->container?->container_number ?? '-' }}</td>
                    <td class="mono">{{ $item->rack_location ?: '-' }}</td>
                    <td class="right">{{ number_format($item->quantity_initial) }}</td>
                    <td class="right">{{ number_format($item->quantity_current) }}</td>
                    <td>{{ $item->unit }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty">Belum ada data stok pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
