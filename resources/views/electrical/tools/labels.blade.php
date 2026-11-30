@extends('layouts.app')

@section('title', 'Cetak Label QR Alat')

@section('content')
    <div class="ei-page-header d-print-none">
        <div>
            <div class="ei-eyebrow">Operasional Elektrikal</div>
            <h1>Label QR Alat</h1>
            <p class="mb-0 text-secondary">Cetak dan tempelkan label pada unit alat untuk mempercepat peminjaman.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('electrical.tools.index') }}" class="btn btn-white border">
                <i class="ti ti-arrow-left me-1"></i> Katalog
            </a>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="ti ti-printer me-1"></i> Cetak
            </button>
        </div>
    </div>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4 ei-label-grid">
        @forelse ($tools as $tool)
            <div class="col">
                <div class="card card-lg h-100 ei-qr-label">
                    <div class="card-body d-flex gap-3 align-items-center">
                        <div class="ei-qr-label-code flex-shrink-0">
                            {!! $qrcodes[$tool->id] ?? '' !!}
                        </div>
                        <div class="min-w-0">
                            <div class="mono fw-bold">{{ $tool->tool_code }}</div>
                            <div class="fw-semibold small">{{ $tool->tool_name }}</div>
                            <div class="text-secondary small">{{ $tool->brand_model ?: ($tool->category ?: 'Alat kelistrikan') }}</div>
                            <div class="text-muted mt-1" style="font-size:.66rem">Scan QR untuk pinjam / lihat peminjam</div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <x-ui.empty-state icon="qrcode" title="Belum ada alat" description="Tambahkan alat terlebih dahulu." />
            </div>
        @endforelse
    </div>
@endsection

@push('scripts')
    <style>
        @media print {
            #content > .navbar-glass,
            #content > nav,
            .sidebar,
            .ei-page-header,
            .d-print-none {
                display: none !important;
            }

            body,
            #content,
            main.custom-container {
                background: #fff !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .ei-label-grid {
                gap: 8px !important;
            }

            .ei-qr-label {
                break-inside: avoid;
                border: 1px dashed #94a3b8 !important;
                box-shadow: none !important;
            }
        }

        .ei-qr-label-code svg {
            width: 96px;
            height: 96px;
        }
    </style>
@endpush
