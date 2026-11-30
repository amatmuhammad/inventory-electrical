@extends('reports.pdf.layout')

@section('title', 'Laporan Histori Peminjaman')

@section('content')
    <table class="summary">
        <tr>
            <td>
                <span class="label">Total Transaksi</span>
                <span class="value">{{ number_format($summary['total']) }}</span>
            </td>
            <td>
                <span class="label">Masih Aktif</span>
                <span class="value">{{ number_format($summary['active']) }}</span>
            </td>
            <td>
                <span class="label">Terlambat</span>
                <span class="value">{{ number_format($summary['overdue']) }}</span>
            </td>
            <td>
                <span class="label">Dikembalikan</span>
                <span class="value">{{ number_format($summary['returned']) }}</span>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:4%">No</th>
                <th style="width:11%">Kode Alat</th>
                <th style="width:21%">Nama Alat</th>
                <th style="width:16%">Peminjam</th>
                <th style="width:5%" class="right">Qty</th>
                <th style="width:15%">Lokasi / Keperluan</th>
                <th style="width:10%">Pinjam</th>
                <th style="width:10%">Batas Kembali</th>
                <th style="width:8%">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $borrow)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="mono">{{ $borrow->tool?->tool_code ?? '-' }}</td>
                    <td>{{ $borrow->tool?->tool_name ?? '-' }}</td>
                    <td>
                        {{ $borrow->borrower?->name ?? '-' }}
                        <div class="muted" style="font-size:8px">{{ $borrow->borrower?->division()->label() }}</div>
                    </td>
                    <td class="right">{{ $borrow->quantity }}</td>
                    <td>{{ $borrow->purpose_location }}</td>
                    <td>{{ $borrow->borrowed_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $borrow->return_due_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $borrow->effectiveStatus()->label() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="empty">Tidak ada transaksi peminjaman pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection
