@extends('layouts.app')

@section('title', 'Laporan & Ekspor')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Monitoring & Pelaporan</div>
            <h1>Laporan & Ekspor</h1>
            <p class="mb-0 text-secondary">
                Unduh laporan inventaris dalam format Excel atau PDF sesuai periode dan cakupan divisi.
            </p>
        </div>
        <span class="ei-pill" data-tone="teal">
            <i class="ti ti-filter"></i> Cakupan: {{ $scopeLabel }}
        </span>
    </div>

    <div class="card card-lg mb-6">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="from">Dari tanggal</label>
                    <input type="date" name="from" id="from" value="{{ $from->format('Y-m-d') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="to">Sampai tanggal</label>
                    <input type="date" name="to" id="to" value="{{ $to->format('Y-m-d') }}" class="form-control">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="ti ti-filter me-1"></i> Terapkan
                    </button>
                    <a href="{{ route('reports.index') }}" class="btn btn-white border">
                        <i class="ti ti-refresh"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        @if ($canWarehouse)
            <div class="col-lg-4">
                <div class="card card-lg h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="ei-stat-icon" data-tone="teal"><i class="ti ti-container"></i></span>
                            <div>
                                <h5 class="mb-0">Inventaris Kontainer</h5>
                                <span class="text-secondary small">Kedatangan kontainer pada periode</span>
                            </div>
                        </div>
                        <div class="ei-stat mb-4">
                            <div class="ei-stat-label">Kontainer Tercatat</div>
                            <div class="ei-stat-value">{{ number_format($summary['containers']) }}</div>
                            <div class="text-secondary small mt-1">
                                {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-auto">
                            <a href="{{ route('reports.export', ['type' => 'containers', 'format' => 'xlsx', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                                class="btn btn-sm btn-outline-success">
                                <i class="ti ti-file-spreadsheet me-1"></i> Excel
                            </a>
                            <a href="{{ route('reports.export', ['type' => 'containers', 'format' => 'pdf', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                                class="btn btn-sm btn-outline-danger">
                                <i class="ti ti-file-type-pdf me-1"></i> PDF
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-lg h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="ei-stat-icon" data-tone="success"><i class="ti ti-packages"></i></span>
                            <div>
                                <h5 class="mb-0">Stok Opname</h5>
                                <span class="text-secondary small">Posisi stok per akhir periode</span>
                            </div>
                        </div>
                        <div class="ei-stat mb-4">
                            <div class="ei-stat-label">SKU Terdaftar</div>
                            <div class="ei-stat-value">{{ number_format($summary['stock']) }}</div>
                            <div class="text-secondary small mt-1">Per {{ $to->translatedFormat('d M Y') }}</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-auto">
                            <a href="{{ route('reports.export', ['type' => 'stock', 'format' => 'xlsx', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                                class="btn btn-sm btn-outline-success">
                                <i class="ti ti-file-spreadsheet me-1"></i> Excel
                            </a>
                            <a href="{{ route('reports.export', ['type' => 'stock', 'format' => 'pdf', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                                class="btn btn-sm btn-outline-danger">
                                <i class="ti ti-file-type-pdf me-1"></i> PDF
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if ($canElectrical)
            <div class="col-lg-4">
                <div class="card card-lg h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <span class="ei-stat-icon" data-tone="warning"><i class="ti ti-arrows-exchange"></i></span>
                            <div>
                                <h5 class="mb-0">Histori Peminjaman</h5>
                                <span class="text-secondary small">Peminjaman, pengembalian, dan keterlambatan</span>
                            </div>
                        </div>
                        <div class="ei-stat mb-4">
                            <div class="ei-stat-label">Transaksi Tercatat</div>
                            <div class="ei-stat-value">{{ number_format($summary['borrows']) }}</div>
                            <div class="text-secondary small mt-1">
                                {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-auto">
                            <a href="{{ route('reports.export', ['type' => 'borrows', 'format' => 'xlsx', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                                class="btn btn-sm btn-outline-success">
                                <i class="ti ti-file-spreadsheet me-1"></i> Excel
                            </a>
                            <a href="{{ route('reports.export', ['type' => 'borrows', 'format' => 'pdf', 'from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                                class="btn btn-sm btn-outline-danger">
                                <i class="ti ti-file-type-pdf me-1"></i> PDF
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="card card-lg mt-6">
        <div class="card-body">
            <div class="d-flex align-items-start gap-3">
                <span class="ei-stat-icon" data-tone="info"><i class="ti ti-info-circle"></i></span>
                <div class="small text-secondary">
                    <strong class="text-body">Tentang laporan:</strong>
                    laporan mengikuti cakupan divisi yang dipilih melalui tombol
                    <em>Semua Divisi / Gudang / Elektrikal</em> di bilah atas.
                    Laporan kontainer memakai tanggal kedatangan, laporan stok memakai posisi stok sampai akhir periode,
                    dan laporan peminjaman memakai tanggal pinjam.
                </div>
            </div>
        </div>
    </div>
@endsection
