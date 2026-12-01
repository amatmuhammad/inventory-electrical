@extends('layouts.app')

@section('title', 'Detail Alat Kelistrikan')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Katalog Alat Kelistrikan</div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <h1 class="mb-0 mono">{{ $tool->tool_code }}</h1>
                <span class="ei-pill" data-tone="{{ $tool->status->tone() }}">
                    <i class="ti ti-{{ $tool->status->icon() }}"></i> {{ $tool->status->label() }}
                </span>
            </div>
            <p class="mb-0 text-secondary mt-1">{{ $tool->tool_name }} · {{ $tool->brand_model ?: 'Tanpa merek' }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('electrical.tools.index') }}" class="btn btn-white border">
                <i class="ti ti-arrow-left me-1"></i> Katalog
            </a>
            @can('electrical.manage')
                <a href="{{ route('electrical.tools.edit', $tool) }}" class="btn btn-white border">
                    <i class="ti ti-edit me-1"></i> Edit
                </a>
            @endcan
            @can('borrow.create')
                @if ($tool->isBorrowable())
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#borrowToolModal">
                        <i class="ti ti-hand-stop me-1"></i> Pinjam Alat
                    </button>
                @endif
            @endcan
        </div>
    </div>

    <div class="row row-cols-2 row-cols-lg-4 g-4 mb-6">
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon"><i class="ti ti-stack-2"></i></span><span class="ei-stat-label">Total Stok</span></div>
            <div class="ei-stat-value">{{ number_format($tool->total_stock) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="success"><i class="ti ti-circle-check"></i></span><span class="ei-stat-label">Tersedia</span></div>
            <div class="ei-stat-value">{{ number_format($tool->available_stock) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="info"><i class="ti ti-clock"></i></span><span class="ei-stat-label">Dipinjam</span></div>
            <div class="ei-stat-value">{{ number_format($tool->total_stock - $tool->available_stock) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="warning"><i class="ti ti-calendar"></i></span><span class="ei-stat-label">Kalibrasi Berikutnya</span></div>
            <div class="ei-stat-value" style="font-size:1.3rem">{{ $tool->next_calibration_date?->translatedFormat('d M Y') ?: '-' }}</div>
        </div></div></div>
    </div>

    <div class="row g-6 mb-6">
        <div class="col-xl-8">
            <div class="card card-lg h-100">
                <div class="card-header border-bottom px-4 py-3">
                    <h5 class="mb-0"><i class="ti ti-info-circle me-1"></i> Informasi Alat</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="ei-hint">Kategori</div>
                            <div class="fw-semibold small">{{ $tool->category ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="ei-hint">Merek / Tipe</div>
                            <div class="fw-semibold small">{{ $tool->brand_model ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="ei-hint">Nomor Seri</div>
                            <div class="mono fw-semibold small">{{ $tool->serial_number ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="ei-hint">Stok Tersedia</div>
                            <div class="mono fw-semibold">{{ $tool->available_stock }} / {{ $tool->total_stock }} unit</div>
                        </div>
                        @if ($tool->notes)
                            <div class="col-12">
                                <div class="ei-hint">Catatan</div>
                                <div class="small">{{ $tool->notes }}</div>
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-top border-dashed">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="small text-secondary">Ketersediaan</span>
                            <span class="small fw-semibold">{{ $tool->availabilityPercentage() }}%</span>
                        </div>
                        <div class="ei-stockbar" data-tone="{{ $tool->stockTone() }}">
                            <span style="width: {{ max(3, $tool->availabilityPercentage()) }}%"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card card-lg h-100">
                <div class="card-header border-bottom px-4 py-3">
                    <h5 class="mb-0"><i class="ti ti-qrcode me-1"></i> QR Code Alat</h5>
                </div>
                <div class="card-body text-center">
                    <div class="bg-white border rounded-3 d-inline-block p-2 mb-3">{!! $qrSvg !!}</div>
                    <div class="mono fw-bold">{{ $tool->tool_code }}</div>
                    <div class="text-secondary small">Cetak dan tempel pada unit alat.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card card-lg mb-6">
        <div class="card-header border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-0"><i class="ti ti-users me-1"></i> Sedang Dipinjam</h5>
                <small class="text-secondary">Transparansi peminjam aktif</small>
            </div>
            <a href="{{ route('electrical.borrows.index', ['q' => $tool->tool_code]) }}" class="small">Direktori lengkap</a>
        </div>
        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th class="d-none d-md-table-cell">Lokasi / Proyek</th>
                        <th>Jumlah</th>
                        <th class="d-none d-lg-table-cell">Mulai</th>
                        <th>Batas Kembali</th>
                        <th>Countdown</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tool->activeBorrowings as $borrow)
                        <tr>
                            <td>
                                <div class="small fw-semibold">{{ $borrow->borrower?->name }}</div>
                                <div class="text-muted" style="font-size:.72rem">{{ $borrow->borrower?->primaryRoleLabel() }}</div>
                            </td>
                            <td class="small text-secondary d-none d-md-table-cell">{{ $borrow->purpose_location }}</td>
                            <td class="mono small">{{ $borrow->quantity }} unit</td>
                            <td class="small text-secondary d-none d-lg-table-cell">{{ $borrow->borrowed_at->translatedFormat('d M Y H:i') }}</td>
                            <td class="small">{{ $borrow->return_due_at->translatedFormat('d M Y H:i') }}</td>
                            <td>
                                <span class="ei-pill" data-tone="{{ $borrow->countdownTone() }}"
                                    data-countdown="{{ $borrow->dueAtIso() }}">{{ $borrow->countdownLabel() }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ui.empty-state icon="circle-check" title="Tidak ada peminjam aktif" description="Semua unit alat ini tersedia." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <h5 class="mb-0"><i class="ti ti-history me-1"></i> Riwayat Peminjaman</h5>
        </div>
        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>Peminjam</th>
                        <th class="d-none d-md-table-cell">Lokasi / Proyek</th>
                        <th>Jumlah</th>
                        <th class="d-none d-lg-table-cell">Dipinjam</th>
                        <th>Status</th>
                        <th class="d-none d-md-table-cell">Kondisi Kembali</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tool->borrowTransactions as $borrow)
                        <tr>
                            <td class="small">{{ $borrow->borrower?->name }}</td>
                            <td class="small text-secondary d-none d-md-table-cell">{{ $borrow->purpose_location }}</td>
                            <td class="mono small">{{ $borrow->quantity }} unit</td>
                            <td class="small text-secondary d-none d-lg-table-cell">{{ $borrow->borrowed_at->translatedFormat('d M Y') }}</td>
                            <td><span class="ei-pill" data-tone="{{ $borrow->effectiveStatus()->tone() }}">{{ $borrow->effectiveStatus()->label() }}</span></td>
                            <td class="small text-secondary d-none d-md-table-cell">{{ $borrow->return_condition?->label() ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ui.empty-state icon="history" title="Belum ada riwayat" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('borrow.create')
        @if ($tool->isBorrowable())
            @push('modals')
                <div class="modal fade" id="borrowToolModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('electrical.borrows.store') }}" enctype="multipart/form-data">
                                @csrf
                                <input type="hidden" name="tool_id" value="{{ $tool->id }}">
                                <div class="modal-header">
                                    <div>
                                        <h5 class="modal-title mb-0">Pinjam {{ $tool->tool_name }}</h5>
                                        <small class="text-secondary">{{ $tool->available_stock }} unit tersedia</small>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <x-ui.input name="quantity" label="Jumlah Pinjam" type="number" min="1"
                                        max="{{ $tool->available_stock }}" value="1" required />
                                    <x-ui.input name="return_due_at" label="Estimasi Waktu Kembali" type="datetime-local"
                                        value="{{ old('return_due_at', now()->addDay()->format('Y-m-d\TH:i')) }}" required />
                                    <x-ui.input name="purpose_location" label="Lokasi Proyek / Keperluan"
                                        placeholder="Contoh: Panel LVMDP Gedung B" required />
                                    <div>
                                        <label for="borrow_photo" class="form-label">Foto Alat Saat Dipinjam <span class="text-danger">*</span></label>
                                        <input type="file" name="photo" id="borrow_photo" class="form-control"
                                            accept="image/*" capture="environment" required>
                                        <div class="form-text">Wajib ambil foto kondisi alat sebelum dibawa. JPG, PNG, atau WEBP maksimal 4 MB.</div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-white border" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary">Konfirmasi</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endpush
        @endif
    @endcan
@endsection
