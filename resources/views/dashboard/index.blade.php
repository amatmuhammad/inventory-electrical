@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $hour = (int) now()->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
        $activeScope = $scope->current($user);
    @endphp

    @if (count($scope->options($user)) > 1)
        <form method="POST" action="{{ route('division-scope.update') }}"
            class="d-flex d-md-none align-items-center gap-2 mb-4">
            @csrf
            <label class="small text-secondary text-nowrap" for="scope-mobile">Cakupan</label>
            <select name="scope" id="scope-mobile" class="form-select form-select-sm"
                onchange="this.form.submit()">
                @foreach ($scope->options($user) as $value => $label)
                    <option value="{{ $value }}" @selected($activeScope === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Ringkasan Operasional</div>
            <h1>{{ $greeting }}, {{ explode(' ', $user->name)[0] }}</h1>
            <p class="mb-0 text-secondary">
                Pantauan {{ $scope->label($activeScope) }} per {{ now()->translatedFormat('l, d F Y') }}
                &middot; {{ $user->primaryRoleLabel() }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('reports.export')
                <a href="{{ route('reports.index') }}" class="btn btn-white border">
                    <i class="ti ti-file-download me-1"></i> Ekspor Laporan
                </a>
            @endcan
            @if ($showWarehouse)
                @can('warehouse.manage')
                    <a href="{{ route('warehouse.containers.create') }}" class="btn btn-primary">
                        <i class="ti ti-plus me-1"></i> Kontainer Baru
                    </a>
                @endcan
            @endif
            @if ($showElectrical)
                <a href="{{ route('electrical.tools.index') }}" class="btn btn-white border">
                    <i class="ti ti-tools me-1"></i> Katalog Alat
                </a>
            @endif
        </div>
    </div>

    <div class="row row-cols-2 row-cols-xl-4 g-4 mb-6">
        @if ($showWarehouse)
            <div class="col">
                <div class="card card-lg h-100">
                    <div class="card-body ei-stat">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ei-stat-icon" data-tone="teal"><i class="ti ti-container"></i></span>
                            <span class="ei-stat-label">Kontainer Bulan Ini</span>
                        </div>
                        <div class="ei-stat-value">{{ number_format($stats['containers_month']) }}</div>
                        <div class="text-secondary small mt-1">
                            {{ number_format($stats['pending_verification']) }} menunggu verifikasi
                            &middot; {{ number_format($stats['total_containers']) }} total
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card card-lg h-100">
                    <div class="card-body ei-stat">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ei-stat-icon"><i class="ti ti-packages"></i></span>
                            <span class="ei-stat-label">Total SKU &amp; Stok</span>
                        </div>
                        <div class="ei-stat-value">{{ number_format($stats['skus']) }}</div>
                        <div class="text-secondary small mt-1">
                            {{ number_format($stats['stock']) }} unit stok tersedia
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card card-lg h-100">
                    <div class="card-body ei-stat">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ei-stat-icon" data-tone="danger"><i class="ti ti-alert-triangle"></i></span>
                            <span class="ei-stat-label">Stok Menipis</span>
                        </div>
                        <div class="ei-stat-value">{{ number_format($stats['low_stock']) }}</div>
                        <div class="text-secondary small mt-1">Sisa stok &le; 25% dari qty awal</div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card card-lg h-100">
                    <div class="card-body ei-stat">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ei-stat-icon" data-tone="warning"><i class="ti ti-activity"></i></span>
                            <span class="ei-stat-label">Mutasi Hari Ini</span>
                        </div>
                        <div class="ei-stat-value">{{ number_format($stats['mutations_today']) }}</div>
                        <div class="text-secondary small mt-1">Barang masuk, keluar, penyesuaian</div>
                    </div>
                </div>
            </div>
        @endif

        @if ($showElectrical)
            <div class="col">
                <div class="card card-lg h-100">
                    <div class="card-body ei-stat">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ei-stat-icon" data-tone="warning"><i class="ti ti-bolt"></i></span>
                            <span class="ei-stat-label">Total Alat Kelistrikan</span>
                        </div>
                        <div class="ei-stat-value">{{ number_format($stats['tool_units']) }}</div>
                        <div class="text-secondary small mt-1">
                            {{ number_format($stats['tools']) }} jenis &middot;
                            {{ number_format($stats['available_units']) }} unit tersedia
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card card-lg h-100">
                    <div class="card-body ei-stat">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ei-stat-icon" data-tone="info"><i class="ti ti-hand-stop"></i></span>
                            <span class="ei-stat-label">Sedang Dipinjam</span>
                        </div>
                        <div class="ei-stat-value">{{ number_format($stats['borrowed_units']) }}</div>
                        <div class="text-secondary small mt-1">
                            {{ number_format($stats['maintenance_tools']) }} alat maintenance
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card card-lg h-100">
                    <div class="card-body ei-stat">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ei-stat-icon" data-tone="warning"><i class="ti ti-clock-exclamation"></i></span>
                            <span class="ei-stat-label">Mendekati Tenggat</span>
                        </div>
                        <div class="ei-stat-value">{{ number_format($stats['due_soon']) }}</div>
                        <div class="text-secondary small mt-1">Batas kembali &le; 24 jam</div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card card-lg h-100 {{ $stats['overdue'] > 0 ? 'border-danger-subtle' : '' }}">
                    <div class="card-body ei-stat">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ei-stat-icon" data-tone="danger"><i class="ti ti-alert-triangle"></i></span>
                            <span class="ei-stat-label">Peminjaman Terlambat</span>
                        </div>
                        <div class="ei-stat-value">{{ number_format($stats['overdue']) }}</div>
                        <div class="text-secondary small mt-1">
                            @if ($stats['overdue'] > 0)
                                <a href="{{ route('electrical.borrows.index', ['due' => 'overdue']) }}"
                                    class="text-danger text-decoration-none">Lihat &amp; eskalasi</a>
                            @else
                                Tidak ada keterlambatan
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="row g-6">
        <div class="col-xl-8">
            @if ($showElectrical)
                <div class="card card-lg mb-6">
                    <div class="card-header border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Prioritas Peminjaman</h5>
                            <small class="text-secondary">Terlambat dan tenggat dalam 24 jam</small>
                        </div>
                        <a href="{{ route('electrical.borrows.index') }}" class="btn btn-sm btn-white border">Lihat semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table ei-table align-middle">
                            <thead>
                                <tr>
                                    <th>Alat</th>
                                    <th>Peminjam</th>
                                    <th class="d-none d-lg-table-cell">Lokasi / Proyek</th>
                                    <th class="d-none d-md-table-cell">Batas Kembali</th>
                                    <th>Sisa Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($urgentBorrows as $borrow)
                                    <tr>
                                        <td>
                                            <div class="small fw-semibold">{{ $borrow->tool?->tool_name ?? '-' }}</div>
                                            <div class="mono text-muted" style="font-size:.7rem">
                                                {{ $borrow->tool?->tool_code }} &middot; {{ $borrow->quantity }} unit
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="ei-avatar ei-avatar-sm">{{ $borrow->borrower?->initials() }}</span>
                                                <div class="min-w-0">
                                                    <div class="small fw-semibold text-truncate" style="max-width:150px">
                                                        {{ $borrow->borrower?->name ?? '-' }}
                                                    </div>
                                                    <div class="text-secondary" style="font-size:.68rem">
                                                        {{ $borrow->borrower?->primaryRoleLabel() }}
                                                    </div>
                                                </div>
                                                @if ($borrow->borrower?->whatsappUrl())
                                                    <a href="{{ $borrow->borrower->whatsappUrl() }}" target="_blank"
                                                        rel="noopener" class="btn btn-sm btn-outline-success py-0 px-2"
                                                        aria-label="Chat WhatsApp {{ $borrow->borrower->name }}">
                                                        <i class="ti ti-brand-whatsapp"></i>
                                                    </a>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="small text-secondary d-none d-lg-table-cell">
                                            {{ $borrow->purpose_location }}
                                        </td>
                                        <td class="small text-nowrap d-none d-md-table-cell">
                                            {{ $borrow->return_due_at->translatedFormat('d M Y H:i') }}
                                        </td>
                                        <td>
                                            <span class="ei-pill" data-tone="{{ $borrow->countdownTone() }}"
                                                data-countdown="{{ $borrow->dueAtIso() }}">
                                                {{ $borrow->countdownLabel() }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5">
                                            <x-ui.empty-state icon="circle-check" title="Tidak ada peminjaman mendesak"
                                                description="Semua alat dipinjam dalam batas waktu yang aman." />
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($showWarehouse)
                <div class="card card-lg mb-6">
                    <div class="card-header border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Kontainer Terbaru</h5>
                            <small class="text-secondary">5 kedatangan terakhir</small>
                        </div>
                        <a href="{{ route('warehouse.containers.index') }}" class="btn btn-sm btn-white border">Lihat semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table ei-table">
                            <thead>
                                <tr>
                                    <th>Kontainer</th>
                                    <th class="d-none d-md-table-cell">Supplier</th>
                                    <th>Kedatangan</th>
                                    <th class="d-none d-lg-table-cell">Barang</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentContainers as $container)
                                    <tr>
                                        <td>
                                            <a href="{{ route('warehouse.containers.show', $container) }}"
                                                class="mono fw-semibold text-decoration-none">
                                                {{ $container->container_number }}
                                            </a>
                                        </td>
                                        <td class="text-secondary small d-none d-md-table-cell">{{ $container->supplier_name ?: '-' }}</td>
                                        <td class="small">{{ $container->arrival_date?->translatedFormat('d M Y') }}</td>
                                        <td class="mono small d-none d-lg-table-cell">{{ $container->items_count }} SKU</td>
                                        <td>
                                            <span class="ei-pill" data-tone="{{ $container->status->tone() }}">
                                                <span class="ei-dot"></span> {{ $container->status->label() }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><x-ui.empty-state icon="container" title="Belum ada kontainer" /></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card card-lg">
                    <div class="card-header border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">Mutasi Stok Terakhir</h5>
                            <small class="text-secondary">Aktivitas keluar-masuk barang</small>
                        </div>
                        <a href="{{ route('warehouse.mutations.index') }}" class="btn btn-sm btn-white border">Lihat semua</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table ei-table">
                            <thead>
                                <tr>
                                    <th>Barang</th>
                                    <th>Jenis</th>
                                    <th>Perubahan</th>
                                    <th class="d-none d-md-table-cell">Oleh</th>
                                    <th class="d-none d-sm-table-cell">Waktu</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentMutations as $mutation)
                                    <tr>
                                        <td>
                                            <div class="small fw-semibold">{{ $mutation->item?->item_name ?? '-' }}</div>
                                            <div class="mono text-muted" style="font-size:.7rem">{{ $mutation->item?->sku_code }}</div>
                                        </td>
                                        <td>
                                            <span class="ei-pill" data-tone="{{ $mutation->type->tone() }}">
                                                <i class="ti ti-{{ $mutation->type->icon() }}"></i>
                                                {{ $mutation->type->shortLabel() }}
                                            </span>
                                        </td>
                                        <td class="mono small fw-semibold text-{{ $mutation->deltaTone() }}">{{ $mutation->deltaLabel() }}</td>
                                        <td class="small text-secondary d-none d-md-table-cell">{{ $mutation->handler?->name ?? 'Sistem' }}</td>
                                        <td class="small text-secondary d-none d-sm-table-cell">{{ $mutation->created_at?->diffForHumans() }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5"><x-ui.empty-state icon="arrows-exchange" title="Belum ada mutasi" /></td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-xl-4">
            @if ($showWarehouse)
                <div class="card card-lg mb-6">
                    <div class="card-header border-bottom px-4 py-3">
                        <h5 class="mb-0"><i class="ti ti-alert-triangle me-1 text-warning"></i> Stok Menipis</h5>
                    </div>
                    <div class="card-body">
                        @forelse ($lowStockItems as $item)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="small fw-semibold">{{ $item->item_name }}</div>
                                        <div class="mono text-muted" style="font-size:.7rem">
                                            {{ $item->sku_code }} &middot; {{ $item->rack_location ?: 'Tanpa rak' }}
                                        </div>
                                    </div>
                                    <span class="ei-pill" data-tone="{{ $item->stockTone() }}">
                                        {{ $item->quantity_current }}/{{ $item->quantity_initial }}
                                    </span>
                                </div>
                                <div class="ei-stockbar mt-2" data-tone="{{ $item->stockTone() }}">
                                    <span style="width: {{ max(3, $item->stockPercentage()) }}%"></span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-secondary py-4">
                                <i class="ti ti-circle-check fs-1 d-block mb-2 text-success"></i>
                                <div class="small">Semua stok dalam kondisi aman.</div>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="card card-lg mb-6">
                    <div class="card-header border-bottom px-4 py-3">
                        <h5 class="mb-0"><i class="ti ti-map-pin me-1"></i> Sebaran Rak</h5>
                    </div>
                    <div class="card-body">
                        @forelse ($rackSummary as $rack)
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom border-dashed">
                                <div class="mono small fw-semibold">{{ $rack->rack_location }}</div>
                                <div class="text-secondary small">{{ $rack->items }} SKU &middot; {{ number_format((int) $rack->stock) }} stok</div>
                            </div>
                        @empty
                            <div class="text-secondary small text-center py-3">Belum ada penempatan rak.</div>
                        @endforelse
                    </div>
                </div>
            @endif

            @can('audit.view')
                <div class="card card-lg">
                    <div class="card-header border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="ti ti-history me-1"></i> Aktivitas Terbaru</h5>
                        <a href="{{ route('security.audit.index') }}" class="small">Semua</a>
                    </div>
                    <div class="card-body">
                        <div class="ei-timeline">
                            @forelse ($recentActivities as $activity)
                                <div class="ei-timeline-item">
                                    <div class="small">{{ $activity->description }}</div>
                                    <div class="text-muted" style="font-size:.7rem">
                                        {{ $activity->causer?->name ?? 'Sistem' }} &middot; {{ $activity->created_at?->diffForHumans() }}
                                    </div>
                                </div>
                            @empty
                                <div class="text-secondary small">Belum ada aktivitas.</div>
                            @endforelse
                        </div>
                    </div>
                </div>
            @endcan
        </div>
    </div>
@endsection
