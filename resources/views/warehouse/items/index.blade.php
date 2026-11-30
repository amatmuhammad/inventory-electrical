@extends('layouts.app')

@section('title', 'Master Barang & Rak')

@section('content')
    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Operasional Gudang</div>
            <h1>Master Barang &amp; Rak</h1>
            <p class="mb-0 text-secondary">Cari barang lintas kontainer berdasarkan SKU, nama, rak, atau kondisi stok.</p>
        </div>
        <a href="{{ route('warehouse.containers.index') }}" class="btn btn-white border">
            <i class="ti ti-container me-1"></i> Kontainer
        </a>
    </div>

    <div class="row row-cols-2 row-cols-lg-4 g-4 mb-6">
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="teal"><i class="ti ti-packages"></i></span><span class="ei-stat-label">Total SKU</span></div>
            <div class="ei-stat-value">{{ number_format($stats['skus']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="success"><i class="ti ti-stack-2"></i></span><span class="ei-stat-label">Total Stok</span></div>
            <div class="ei-stat-value">{{ number_format($stats['stock']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="warning"><i class="ti ti-alert-triangle"></i></span><span class="ei-stat-label">Stok Menipis</span></div>
            <div class="ei-stat-value">{{ number_format($stats['low']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="danger"><i class="ti ti-package-off"></i></span><span class="ei-stat-label">Stok Habis</span></div>
            <div class="ei-stat-value">{{ number_format($stats['empty']) }}</div>
        </div></div></div>
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <form method="GET" class="row g-2 align-items-end">
                @if (request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif
                <div class="col-md-3">
                    <label class="form-label" for="q">Cari barang</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control"
                        placeholder="SKU, nama, kategori, rak">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="container">Kontainer</label>
                    <select name="container" id="container" class="form-select">
                        <option value="">Semua kontainer</option>
                        @foreach ($containers as $container)
                            <option value="{{ $container->id }}" @selected(request('container') === $container->id)>
                                {{ $container->container_number }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="rack">Rak</label>
                    <select name="rack" id="rack" class="form-select">
                        <option value="">Semua rak</option>
                        @foreach ($racks as $rack)
                            <option value="{{ $rack }}" @selected(request('rack') === $rack)>{{ $rack }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="stock">Stok</label>
                    <select name="stock" id="stock" class="form-select">
                        <option value="">Semua</option>
                        <option value="low" @selected(request('stock') === 'low')>Menipis</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="ti ti-search"></i></button>
                    <a href="{{ route('warehouse.items.index') }}" class="btn btn-white border"><i class="ti ti-refresh"></i></a>
                </div>
            </form>
        </div>

        @include('partials.table-toolbar', ['paginator' => $items])

        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>SKU / Barang</th>
                        <th class="d-none d-md-table-cell">Kontainer</th>
                        <th class="d-none d-lg-table-cell">Kategori</th>
                        <th>Rak</th>
                        <th>Stok</th>
                        <th class="d-none d-xl-table-cell">Kondisi</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>
                                <div class="mono fw-semibold small">{{ $item->sku_code }}</div>
                                <div class="small">{{ $item->item_name }}</div>
                            </td>
                            <td class="d-none d-md-table-cell">
                                @if ($item->container)
                                    <a href="{{ route('warehouse.containers.show', $item->container) }}"
                                        class="mono small text-decoration-none">{{ $item->container->container_number }}</a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="small text-secondary d-none d-lg-table-cell">{{ $item->category ?: '-' }}</td>
                            <td class="mono small">{{ $item->rack_location ?: '-' }}</td>
                            <td style="min-width:110px">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="mono small fw-semibold">{{ $item->quantity_current }} / {{ $item->quantity_initial }}</span>
                                    <span class="small text-secondary">{{ $item->unit }}</span>
                                </div>
                                <div class="ei-stockbar" data-tone="{{ $item->stockTone() }}">
                                    <span style="width: {{ max(3, $item->stockPercentage()) }}%"></span>
                                </div>
                            </td>
                            <td class="small text-secondary d-none d-xl-table-cell">{{ $item->condition_note ?: '-' }}</td>
                            <td class="text-end">
                                @if ($item->container)
                                    <a href="{{ route('warehouse.containers.show', $item->container) }}"
                                        class="btn btn-sm btn-white border" title="Buka kontainer">
                                        <i class="ti ti-arrow-up-right"></i>
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-ui.empty-state icon="packages" title="Barang tidak ditemukan"
                                    description="Ubah filter pencarian atau tambahkan barang melalui detail kontainer." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="card-footer border-top bg-transparent px-4 py-3">{{ $items->links() }}</div>
        @endif
    </div>
@endsection
