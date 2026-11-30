@extends('layouts.app')

@section('title', 'Inventaris Kontainer')

@section('content')
    @php
        use App\Enums\ContainerStatusEnum;
    @endphp

    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Operasional Gudang</div>
            <h1>Inventaris Kontainer</h1>
            <p class="mb-0 text-secondary">Kelola kedatangan kontainer, manifest, dan verifikasi barang.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @can('warehouse.manage')
                <a href="{{ route('warehouse.containers.template') }}" class="btn btn-white border">
                    <i class="ti ti-file-download me-1"></i> Template Import
                </a>
                <a href="{{ route('warehouse.containers.create') }}" class="btn btn-primary">
                    <i class="ti ti-plus me-1"></i> Kontainer Baru
                </a>
            @endcan
        </div>
    </div>

    <div class="row row-cols-2 row-cols-lg-3 row-cols-xl-6 g-4 mb-6">
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="teal"><i class="ti ti-container"></i></span><span class="ei-stat-label">Total Kontainer</span></div>
            <div class="ei-stat-value">{{ number_format($stats['total']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="warning"><i class="ti ti-file-pencil"></i></span><span class="ei-stat-label">Draft</span></div>
            <div class="ei-stat-value">{{ number_format($stats['draft']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon"><i class="ti ti-circle-check"></i></span><span class="ei-stat-label">Terverifikasi</span></div>
            <div class="ei-stat-value">{{ number_format($stats['verified']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="success"><i class="ti ti-circle-check-filled"></i></span><span class="ei-stat-label">Selesai</span></div>
            <div class="ei-stat-value">{{ number_format($stats['completed']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon"><i class="ti ti-packages"></i></span><span class="ei-stat-label">Total SKU</span></div>
            <div class="ei-stat-value">{{ number_format($stats['items']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="success"><i class="ti ti-stack-2"></i></span><span class="ei-stat-label">Stok Aktual</span></div>
            <div class="ei-stat-value">{{ number_format($stats['stock']) }}</div>
        </div></div></div>
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <form method="GET" class="row g-2 align-items-end">
                @if (request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif
                <div class="col-md-6">
                    <label class="form-label" for="q">Cari kontainer</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Nomor kontainer, segel, supplier, surat jalan">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach (ContainerStatusEnum::options() as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="ti ti-search me-1"></i> Filter</button>
                    <a href="{{ route('warehouse.containers.index') }}" class="btn btn-white border"><i class="ti ti-refresh"></i></a>
                </div>
            </form>
        </div>

        @include('partials.table-toolbar', ['paginator' => $containers])

        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>Kontainer</th>
                        <th class="d-none d-lg-table-cell">Supplier / Surat Jalan</th>
                        <th class="d-none d-md-table-cell">Kedatangan</th>
                        <th class="d-none d-md-table-cell">Barang</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($containers as $container)
                        <tr>
                            <td>
                                <a href="{{ route('warehouse.containers.show', $container) }}"
                                    class="mono fw-bold text-decoration-none d-block">{{ $container->container_number }}</a>
                                <div class="text-muted" style="font-size:.72rem">
                                    Segel: <span class="mono">{{ $container->seal_number ?: '-' }}</span>
                                </div>
                            </td>
                            <td class="d-none d-lg-table-cell">
                                <div class="small">{{ $container->supplier_name ?: '-' }}</div>
                                <div class="text-secondary" style="font-size:.72rem">{{ $container->delivery_note_number ?: '-' }}</div>
                            </td>
                            <td class="small d-none d-md-table-cell">
                                {{ $container->arrival_date?->translatedFormat('d M Y') }}
                                <div class="text-muted" style="font-size:.72rem">{{ $container->creator?->name }}</div>
                            </td>
                            <td class="mono small d-none d-md-table-cell">{{ $container->items_count }} SKU</td>
                            <td>
                                <span class="ei-pill" data-tone="{{ $container->status->tone() }}">
                                    <span class="ei-dot"></span> {{ $container->status->label() }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="{{ route('warehouse.containers.show', $container) }}"
                                        class="btn btn-sm btn-white border" title="Detail"><i class="ti ti-eye"></i></a>
                                    @can('warehouse.manage')
                                        <a href="{{ route('warehouse.containers.edit', $container) }}"
                                            class="btn btn-sm btn-white border" title="Edit"><i class="ti ti-edit"></i></a>
                                    @endcan
                                    @can('warehouse.delete')
                                        <form method="POST" action="{{ route('warehouse.containers.destroy', $container) }}"
                                            onsubmit="return confirm('Hapus kontainer {{ $container->container_number }} beserta barangnya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="ti ti-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state icon="container" title="Belum ada kontainer"
                                    description="Tambahkan kontainer baru untuk mulai mencatat barang masuk.">
                                    @can('warehouse.manage')
                                        <a href="{{ route('warehouse.containers.create') }}" class="btn btn-primary btn-sm">Kontainer Baru</a>
                                    @endcan
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($containers->hasPages())
            <div class="card-footer border-top bg-transparent px-4 py-3">{{ $containers->links() }}</div>
        @endif
    </div>
@endsection
