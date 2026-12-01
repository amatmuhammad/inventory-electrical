@extends('layouts.app')

@section('title', 'Alat Sedang Dipinjam')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Transparansi Elektrikal</div>
            <h1>Alat Sedang Dipinjam</h1>
            <p class="mb-0 text-secondary">Lihat siapa meminjam alat, lokasi penggunaan, dan sisa waktu pengembalian.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('electrical.tools.index') }}" class="btn btn-white border">
                <i class="ti ti-tools me-1"></i> Katalog Alat
            </a>
            <a href="{{ route('electrical.borrows.mine') }}" class="btn btn-primary">
                <i class="ti ti-user me-1"></i> Peminjaman Saya
            </a>
        </div>
    </div>

    <div class="row row-cols-2 row-cols-lg-4 g-4 mb-6">
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="info"><i class="ti ti-hand-stop"></i></span><span class="ei-stat-label">Peminjaman Aktif</span></div>
            <div class="ei-stat-value">{{ number_format($stats['active']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="warning"><i class="ti ti-clock"></i></span><span class="ei-stat-label">Mendekati Tenggat</span></div>
            <div class="ei-stat-value">{{ number_format($stats['due_soon']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="danger"><i class="ti ti-alert-triangle"></i></span><span class="ei-stat-label">Terlambat</span></div>
            <div class="ei-stat-value">{{ number_format($stats['overdue']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon"><i class="ti ti-users"></i></span><span class="ei-stat-label">Peminjam Unik</span></div>
            <div class="ei-stat-value">{{ number_format($stats['borrowers']) }}</div>
        </div></div></div>
    </div>

    <div class="card card-lg mb-6">
        <div class="card-body py-3">
            <form method="GET" class="row g-2 align-items-end">
                @if (request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif
                <div class="col-lg-8">
                    <label class="form-label" for="q">Cari</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Nama alat, kode, peminjam, atau lokasi proyek">
                </div>
                <div class="col-lg-2">
                    <label class="form-label" for="due">Waktu</label>
                    <select name="due" id="due" class="form-select">
                        <option value="">Semua</option>
                        <option value="overdue" @selected(request('due') === 'overdue')>Terlambat</option>
                        <option value="soon" @selected(request('due') === 'soon')>Tenggat &lt; 24 Jam</option>
                        <option value="safe" @selected(request('due') === 'safe')>Aman</option>
                    </select>
                </div>
                <div class="col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="ti ti-search"></i></button>
                    <a href="{{ route('electrical.borrows.index') }}" class="btn btn-white border"><i class="ti ti-refresh"></i></a>
                </div>
            </form>
        </div>

        @include('partials.table-toolbar', ['paginator' => $borrows])
    </div>

    <div class="row row-cols-1 row-cols-lg-2 g-4">
        @forelse ($borrows as $borrow)
            <div class="col">
                <div class="card card-lg h-100 ei-borrow-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <div class="min-w-0">
                                <div class="mono fw-bold">{{ $borrow->tool?->tool_code }}</div>
                                <h5 class="mb-1">{{ $borrow->tool?->tool_name }}</h5>
                                <div class="text-secondary small">
                                    {{ $borrow->tool?->brand_model ?: 'Alat kelistrikan' }} · {{ $borrow->quantity }} unit
                                </div>
                            </div>
                            <span class="ei-pill flex-shrink-0" data-tone="{{ $borrow->countdownTone() }}"
                                data-countdown="{{ $borrow->dueAtIso() }}">{{ $borrow->countdownLabel() }}</span>
                        </div>

                        <div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-body-tertiary mb-3">
                            <span class="ei-avatar">{{ $borrow->borrower?->initials() }}</span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold small">{{ $borrow->borrower?->name }}</div>
                                <div class="text-secondary" style="font-size:.72rem">{{ $borrow->borrower?->primaryRoleLabel() }}</div>
                            </div>
                            @if ($borrow->borrower?->whatsappUrl())
                                <a href="{{ $borrow->borrower->whatsappUrl() }}" target="_blank" rel="noopener"
                                    class="btn btn-sm btn-outline-success">
                                    <i class="ti ti-brand-whatsapp"></i> Chat WA
                                </a>
                            @endif
                        </div>

                        <div class="row g-2 small">
                            <div class="col-sm-6">
                                <div class="ei-hint">Lokasi / Proyek</div>
                                <div class="fw-semibold">{{ $borrow->purpose_location }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="ei-hint">Batas Kembali</div>
                                <div class="mono fw-semibold">{{ $borrow->return_due_at->translatedFormat('d M Y H:i') }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="ei-hint">Mulai Dipinjam</div>
                                <div>{{ $borrow->borrowed_at->translatedFormat('d M Y H:i') }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="ei-hint">Status</div>
                                <span class="ei-pill" data-tone="{{ $borrow->effectiveStatus()->tone() }}">
                                    {{ $borrow->effectiveStatus()->label() }}
                                </span>
                            </div>
                        </div>

                        @if ($borrow->borrowPhotoUrl())
                            <a href="{{ $borrow->borrowPhotoUrl() }}" target="_blank" rel="noopener"
                                class="d-inline-flex align-items-center gap-2 small text-decoration-none mt-3">
                                <img src="{{ $borrow->borrowPhotoUrl() }}" alt="Foto alat {{ $borrow->tool?->tool_name }}"
                                    class="rounded-2 border" style="width:48px;height:48px;object-fit:cover">
                                <span>Lihat foto saat dipinjam</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card card-lg">
                    <div class="card-body">
                        <x-ui.empty-state icon="circle-check" title="Tidak ada alat yang dipinjam"
                            description="Semua alat sedang tersedia di gudang." />
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    @if ($borrows->hasPages())
        <div class="mt-6">{{ $borrows->links() }}</div>
    @endif
@endsection
