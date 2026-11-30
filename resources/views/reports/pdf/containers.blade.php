@extends('reports.pdf.layout')

@section('title', 'Laporan Inventaris Kontainer')

@section('content')
    <table class="summary">
        <tr>
            <td>
                <span class="label">Total Kontainer</span>
                <span class="value">{{ number_format($summary['total']) }}</span>
            </td>
            <td>
                <span class="label">Total SKU</span>
                <span class="value">{{ number_format($summary['items']) }}</span>
            </td>
            <td>
                <span class="label">Kontainer Selesai</span>
                <span class="value">{{ number_format($summary['completed']) }}</span>
            </td>
            <td>
                <span class="label">Menunggu Verifikasi</span>
                <span class="value">{{ number_format($summary['draft']) }}</span>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:18%">Nomor Kontainer</th>
                <th style="width:14%">Nomor Segel</th>
                <th style="width:11%">Kedatangan</th>
                <th style="width:22%">Pemasok</th>
                <th style="width:8%" class="right">SKU</th>
                <th style="width:11%">Status</th>
                <th style="width:12%">Surat Jalan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $container)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="mono">{{ $container->container_number }}</td>
                    <td class="mono">{{ $container->seal_number ?: '-' }}</td>
                    <td>{{ $container->arrival_date?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $container->supplier_name ?: '-' }}</td>
                    <td class="right">{{ number_format($container->items_count) }}</td>
                    <td>{{ $container->status->label() }}</td>
                    <td>{{ $container->delivery_note_number ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty">Tidak ada kontainer pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
