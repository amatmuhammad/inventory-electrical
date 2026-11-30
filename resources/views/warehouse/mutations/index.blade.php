@extends('layouts.app')

@section('title', 'Riwayat Mutasi')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Operasional Gudang</div>
            <h1>Riwayat Mutasi Stok</h1>
            <p class="mb-0 text-secondary">Seluruh transaksi barang masuk, keluar, dan penyesuaian stok.</p>
        </div>
        <a href="{{ route('warehouse.items.index') }}" class="btn btn-white border">
            <i class="ti ti-packages me-1"></i> Master Barang
        </a>
    </div>

    <div class="row row-cols-2 row-cols-lg-4 g-4 mb-6">
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="teal"><i class="ti ti-activity"></i></span><span class="ei-stat-label">Mutasi Hari Ini</span></div>
            <div class="ei-stat-value">{{ number_format($stats['today']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="success"><i class="ti ti-arrow-down-circle"></i></span><span class="ei-stat-label">Masuk Bulan Ini</span></div>
            <div class="ei-stat-value">{{ number_format((int) $stats['in']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="danger"><i class="ti ti-arrow-up-circle"></i></span><span class="ei-stat-label">Keluar Bulan Ini</span></div>
            <div class="ei-stat-value">{{ number_format((int) $stats['out']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="warning"><i class="ti ti-adjustments-horizontal"></i></span><span class="ei-stat-label">Penyesuaian</span></div>
            <div class="ei-stat-value">{{ number_format($stats['adjust']) }}</div>
        </div></div></div>
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <form method="GET" class="row g-2 align-items-end">
                @if (request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif
                <div class="col-md-5">
                    <label class="form-label" for="q">Cari barang</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control"
                        placeholder="SKU atau nama barang">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="type">Jenis</label>
                    <select name="type" id="type" class="form-select">
                        <option value="">Semua jenis</option>
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="container">Kontainer</label>
                    <select name="container" id="container" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($containers as $container)
                            <option value="{{ $container->id }}" @selected(request('container') === $container->id)>
                                {{ $container->container_number }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="ti ti-filter"></i></button>
                    <a href="{{ route('warehouse.mutations.index') }}" class="btn btn-white border"><i class="ti ti-refresh"></i></a>
                </div>
            </form>
        </div>

        @include('partials.table-toolbar', ['paginator' => $mutations])

        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th class="d-none d-sm-table-cell">Waktu</th>
                        <th>Barang</th>
                        <th class="d-none d-xl-table-cell">Kontainer</th>
                        <th>Jenis</th>
                        <th>Perubahan</th>
                        <th class="d-none d-xl-table-cell">Rak</th>
                        <th class="d-none d-lg-table-cell">Tujuan / Catatan</th>
                        <th class="d-none d-md-table-cell">Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mutations as $mutation)
                        <tr>
                            <td class="text-nowrap d-none d-sm-table-cell">
                                <div class="small">{{ $mutation->created_at?->translatedFormat('d M Y') }}</div>
                                <div class="mono text-muted" style="font-size:.7rem">{{ $mutation->created_at?->format('H:i') }}</div>
                            </td>
                            <td>
                                <div class="small fw-semibold">{{ $mutation->item?->item_name ?? '-' }}</div>
                                <div class="mono text-muted" style="font-size:.7rem">{{ $mutation->item?->sku_code }}</div>
                            </td>
                            <td class="d-none d-xl-table-cell">
                                @if ($mutation->item?->container)
                                    <a href="{{ route('warehouse.containers.show', $mutation->item->container) }}"
                                        class="mono small text-decoration-none">{{ $mutation->item->container->container_number }}</a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <span class="ei-pill" data-tone="{{ $mutation->type->tone() }}">
                                    <i class="ti ti-{{ $mutation->type->icon() }}"></i>
                                    {{ $mutation->type->shortLabel() }}
                                </span>
                            </td>
                            <td class="mono small">
                                {{ $mutation->before_stock }} → <strong>{{ $mutation->after_stock }}</strong>
                                <span class="text-{{ $mutation->deltaTone() }}">({{ $mutation->deltaLabel() }})</span>
                            </td>
                            <td class="mono small text-secondary d-none d-xl-table-cell">
                                {{ $mutation->rack_location_from ?: '-' }}
                                @if ($mutation->rack_location_to && $mutation->rack_location_to !== $mutation->rack_location_from)
                                    → {{ $mutation->rack_location_to }}
                                @endif
                            </td>
                            <td class="small text-secondary d-none d-lg-table-cell">{{ $mutation->purpose ?: $mutation->notes ?: '-' }}</td>
                            <td class="small d-none d-md-table-cell">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="ei-avatar ei-avatar-sm">{{ $mutation->handler?->initials() ?? 'SY' }}</span>
                                    {{ $mutation->handler?->name ?? 'Sistem' }}
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-ui.empty-state icon="arrows-exchange" title="Belum ada mutasi"
                                    description="Mutasi akan tercatat saat barang masuk, keluar, atau disesuaikan." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($mutations->hasPages())
            <div class="card-footer border-top bg-transparent px-4 py-3">{{ $mutations->links() }}</div>
        @endif
    </div>
@endsection
