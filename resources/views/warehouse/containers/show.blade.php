@extends('layouts.app')

@section('title', 'Detail Kontainer')

@section('content')
    @php
        use App\Enums\StockMutationTypeEnum;
    @endphp

    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Inventaris Kontainer</div>
            <div class="d-flex flex-wrap align-items-center gap-3">
                <h1 class="mb-0 mono">{{ $container->container_number }}</h1>
                <span class="ei-pill" data-tone="{{ $container->status->tone() }}">
                    <span class="ei-dot"></span> {{ $container->status->label() }}
                </span>
            </div>
            <p class="mb-0 text-secondary mt-1">
                {{ $container->supplier_name ?: 'Tanpa supplier' }} ·
                Tiba {{ $container->arrival_date?->translatedFormat('d F Y H:i') }}
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('warehouse.containers.index') }}" class="btn btn-white border">
                <i class="ti ti-arrow-left me-1"></i> Daftar
            </a>
            @can('warehouse.manage')
                <a href="{{ route('warehouse.containers.edit', $container) }}" class="btn btn-white border">
                    <i class="ti ti-edit me-1"></i> Edit
                </a>
            @endcan
            @can('warehouse.verify')
                @if ($container->status !== \App\Enums\ContainerStatusEnum::COMPLETED)
                    <form method="POST" action="{{ route('warehouse.containers.verify', $container) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-circle-check me-1"></i> Verifikasi
                        </button>
                    </form>
                    <form method="POST" action="{{ route('warehouse.containers.complete', $container) }}"
                        onsubmit="return confirm('Tandai kontainer ini selesai?')">
                        @csrf
                        <button type="submit" class="btn btn-outline-success">
                            <i class="ti ti-flag-check me-1"></i> Selesaikan
                        </button>
                    </form>
                @endif
            @endcan
        </div>
    </div>

    @if (session('import_errors'))
        <x-ui.alert type="warning">
            <strong>Sebagian baris tidak diimpor:</strong>
            <ul class="mb-0 mt-2 ps-3">
                @foreach (session('import_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-ui.alert>
    @endif

    <div class="row row-cols-2 row-cols-lg-4 g-4 mb-6">
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="teal"><i class="ti ti-packages"></i></span><span class="ei-stat-label">Jumlah SKU</span></div>
            <div class="ei-stat-value">{{ number_format($stats['skus']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon"><i class="ti ti-package"></i></span><span class="ei-stat-label">Stok Awal</span></div>
            <div class="ei-stat-value">{{ number_format($stats['initial']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="success"><i class="ti ti-stack-2"></i></span><span class="ei-stat-label">Stok Saat Ini</span></div>
            <div class="ei-stat-value">{{ number_format($stats['current']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="danger"><i class="ti ti-alert-triangle"></i></span><span class="ei-stat-label">Stok Menipis</span></div>
            <div class="ei-stat-value">{{ number_format($stats['low']) }}</div>
        </div></div></div>
    </div>

    <div class="row g-6 mb-6">
        <div class="col-xl-8">
            <div class="card card-lg h-100">
                <div class="card-header border-bottom px-4 py-3">
                    <h5 class="mb-0"><i class="ti ti-info-circle me-1"></i> Informasi Kontainer</h5>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="ei-hint">Nomor Segel</div>
                            <div class="mono fw-semibold">{{ $container->seal_number ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="ei-hint">Surat Jalan</div>
                            <div class="mono fw-semibold">{{ $container->delivery_note_number ?: '-' }}</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="ei-hint">Dibuat Oleh</div>
                            <div class="fw-semibold small">{{ $container->creator?->name ?? '-' }}</div>
                        </div>
                        <div class="col-sm-6 col-lg-3">
                            <div class="ei-hint">Diverifikasi</div>
                            <div class="fw-semibold small">
                                {{ $container->verifier?->name ?? 'Belum' }}
                                @if ($container->verified_at)
                                    <div class="text-muted" style="font-size:.7rem">{{ $container->verified_at->translatedFormat('d M Y H:i') }}</div>
                                @endif
                            </div>
                        </div>
                        @if ($container->notes)
                            <div class="col-12">
                                <div class="ei-hint">Catatan</div>
                                <div class="small">{{ $container->notes }}</div>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top border-dashed">
                        @if ($container->manifest_doc_path)
                            <a href="{{ route('warehouse.containers.manifest', $container) }}" class="btn btn-white border btn-sm">
                                <i class="ti ti-file-download me-1"></i> Unduh Manifest
                            </a>
                        @else
                            <span class="ei-pill" data-tone="secondary"><i class="ti ti-file-off"></i> Manifest belum diunggah</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card card-lg h-100">
                <div class="card-header border-bottom px-4 py-3">
                    <h5 class="mb-0"><i class="ti ti-map-pin me-1"></i> Sebaran Rak</h5>
                </div>
                <div class="card-body">
                    @forelse ($rackSummary as $rack => $summary)
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom border-dashed">
                            <span class="mono small fw-semibold">{{ $rack }}</span>
                            <span class="text-secondary small">{{ $summary['items'] }} SKU · {{ number_format($summary['stock']) }} stok</span>
                        </div>
                    @empty
                        <div class="text-secondary small text-center py-3">Barang belum ditempatkan ke rak.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @can('warehouse.manage')
        <div class="card card-lg mb-6">
            <div class="card-body">
                <div class="row g-4 align-items-end">
                    <div class="col-lg-5">
                        <h5 class="mb-1"><i class="ti ti-file-spreadsheet me-1"></i> Import Barang Massal</h5>
                        <p class="mb-0 text-secondary small">
                            Unggah Excel/CSV dengan kolom SKU, Nama Barang, dan Jumlah. Barang baru akan ditambahkan,
                            SKU yang sudah ada akan ditambah stoknya.
                        </p>
                    </div>
                    <div class="col-lg-7">
                        <form method="POST" action="{{ route('warehouse.containers.import', $container) }}"
                            enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-end">
                            @csrf
                            <div class="flex-grow-1" style="min-width:220px">
                                <input type="file" name="file" accept=".csv,.txt,.xlsx,.xls"
                                    class="form-control @error('file') is-invalid @enderror" required>
                                @error('file')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="ti ti-upload me-1"></i> Import
                            </button>
                            <a href="{{ route('warehouse.containers.template') }}" class="btn btn-white border">
                                <i class="ti ti-download"></i>
                            </a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endcan

    <div class="card card-lg mb-6">
        <div class="card-header border-bottom px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h5 class="mb-0"><i class="ti ti-packages me-1"></i> Barang dalam Kontainer</h5>
                <small class="text-secondary">{{ $items->total() }} SKU terdaftar</small>
            </div>
            @can('warehouse.manage')
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addItemModal">
                    <i class="ti ti-plus me-1"></i> Tambah Barang
                </button>
            @endcan
        </div>

        @include('partials.table-toolbar', ['paginator' => $items])

        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>SKU / Barang</th>
                        <th class="d-none d-lg-table-cell">Kategori</th>
                        <th class="d-none d-sm-table-cell">Rak</th>
                        <th>Stok</th>
                        <th class="d-none d-xl-table-cell">Kondisi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>
                                <div class="mono fw-semibold small">{{ $item->sku_code }}</div>
                                <div class="small">{{ $item->item_name }}</div>
                                <div class="text-muted" style="font-size:.7rem">{{ $item->mutations_count }} mutasi</div>
                            </td>
                            <td class="small text-secondary d-none d-lg-table-cell">{{ $item->category ?: '-' }}</td>
                            <td class="mono small d-none d-sm-table-cell">{{ $item->rack_location ?: '-' }}</td>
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
                                <div class="d-flex justify-content-end gap-1">
                                    @can('warehouse.manage')
                                        <button type="button" class="btn btn-sm btn-primary" title="Mutasi stok"
                                            data-bs-toggle="modal" data-bs-target="#mutationModal"
                                            data-action="{{ route('warehouse.containers.items.mutations.store', [$container, $item]) }}"
                                            data-name="{{ $item->item_name }}"
                                            data-sku="{{ $item->sku_code }}"
                                            data-unit="{{ $item->unit }}"
                                            data-stock="{{ $item->quantity_current }}"
                                            data-rack="{{ $item->rack_location }}">
                                            <i class="ti ti-arrows-exchange"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-white border" title="Edit barang"
                                            data-bs-toggle="modal" data-bs-target="#editItemModal"
                                            data-action="{{ route('warehouse.containers.items.update', [$container, $item]) }}"
                                            data-sku-code="{{ $item->sku_code }}"
                                            data-item-name="{{ $item->item_name }}"
                                            data-category="{{ $item->category }}"
                                            data-unit-value="{{ $item->unit }}"
                                            data-rack="{{ $item->rack_location }}"
                                            data-note="{{ $item->condition_note }}">
                                            <i class="ti ti-edit"></i>
                                        </button>
                                    @endcan
                                    @can('warehouse.delete')
                                        <form method="POST" action="{{ route('warehouse.containers.items.destroy', [$container, $item]) }}"
                                            onsubmit="return confirm('Hapus barang {{ $item->item_name }}?')">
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
                                <x-ui.empty-state icon="packages" title="Belum ada barang"
                                    description="Tambahkan barang secara manual atau import dari Excel/CSV." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="card-footer border-top bg-transparent px-4 py-3 d-flex justify-content-center">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="ti ti-history me-1"></i> Mutasi Terakhir</h5>
            <a href="{{ route('warehouse.mutations.index', ['container' => $container->id]) }}" class="small">Riwayat lengkap</a>
        </div>
        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th class="d-none d-sm-table-cell">Waktu</th>
                        <th>Barang</th>
                        <th>Jenis</th>
                        <th>Perubahan</th>
                        <th class="d-none d-xl-table-cell">Rak</th>
                        <th class="d-none d-xl-table-cell">Tujuan / Catatan</th>
                        <th class="d-none d-md-table-cell">Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($mutations as $mutation)
                        <tr>
                            <td class="small text-secondary text-nowrap d-none d-sm-table-cell">{{ $mutation->created_at?->translatedFormat('d M Y H:i') }}</td>
                            <td>
                                <div class="small fw-semibold">{{ $mutation->item?->item_name }}</div>
                                <div class="mono text-muted" style="font-size:.7rem">{{ $mutation->item?->sku_code }}</div>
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
                            <td class="small text-secondary d-none d-xl-table-cell">{{ $mutation->purpose ?: $mutation->notes ?: '-' }}</td>
                            <td class="small d-none d-md-table-cell">{{ $mutation->handler?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7"><x-ui.empty-state icon="arrows-exchange" title="Belum ada mutasi" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('warehouse.manage')
        @push('modals')
            {{-- Tambah barang --}}
            <div class="modal fade" id="addItemModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('warehouse.containers.items.store', $container) }}">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title">Tambah Barang</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6"><x-ui.input name="sku_code" label="SKU" class="mono" required /></div>
                                    <div class="col-md-6"><x-ui.input name="item_name" label="Nama Barang" required /></div>
                                    <div class="col-md-6"><x-ui.input name="category" label="Kategori" /></div>
                                    <div class="col-md-6"><x-ui.input name="quantity_initial" label="Jumlah Awal" type="number" min="1" required /></div>
                                    <div class="col-md-6"><x-ui.input name="unit" label="Satuan" value="pcs" required /></div>
                                    <div class="col-md-6"><x-ui.input name="rack_location" label="Lokasi Rak" placeholder="Rak A-01" class="mono" /></div>
                                    <div class="col-12">
                                        <label for="add_condition_note" class="form-label">Catatan Kondisi</label>
                                        <textarea name="condition_note" id="add_condition_note" rows="2" class="form-control"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-white border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Barang</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Edit barang --}}
            <div class="modal fade" id="editItemModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" id="editItemForm">
                            @csrf
                            @method('PUT')
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Barang</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="row g-3">
                                    <div class="col-md-6"><x-ui.input name="sku_code" id="edit_sku_code" label="SKU" class="mono" required /></div>
                                    <div class="col-md-6"><x-ui.input name="item_name" id="edit_item_name" label="Nama Barang" required /></div>
                                    <div class="col-md-6"><x-ui.input name="category" id="edit_category" label="Kategori" /></div>
                                    <div class="col-md-6"><x-ui.input name="unit" id="edit_unit" label="Satuan" required /></div>
                                    <div class="col-md-6"><x-ui.input name="rack_location" id="edit_rack" label="Lokasi Rak" class="mono" /></div>
                                    <div class="col-12">
                                        <label for="edit_condition_note" class="form-label">Catatan Kondisi</label>
                                        <textarea name="condition_note" id="edit_condition_note" rows="2" class="form-control"></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-white border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Mutasi --}}
            <div class="modal fade" id="mutationModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" id="mutationForm">
                            @csrf
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title mb-0">Catat Mutasi Stok</h5>
                                    <small class="text-secondary" id="mutation-subtitle"></small>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="alert alert-info border-0 small d-flex justify-content-between">
                                    <span>Stok saat ini</span>
                                    <span class="mono fw-bold" id="mutation-stock"></span>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Jenis Mutasi</label>
                                    <div class="d-flex flex-column gap-2">
                                        @foreach (StockMutationTypeEnum::cases() as $type)
                                            <label class="d-flex gap-3 align-items-start p-2 border rounded-3">
                                                <input class="form-check-input mt-1" type="radio" name="type"
                                                    value="{{ $type->value }}" @checked($loop->first)>
                                                <span>
                                                    <span class="d-block fw-semibold small">{{ $type->label() }}</span>
                                                    <span class="d-block text-secondary" style="font-size:.75rem">{{ $type->description() }}</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <x-ui.input name="quantity" label="Jumlah" type="number" min="0" required />

                                <x-ui.input name="rack_location" id="mutation_rack" label="Rak Tujuan (untuk barang masuk)"
                                    class="mono" placeholder="Rak A-01" />

                                <x-ui.input name="purpose" label="Tujuan / Keterangan" placeholder="Contoh: Pekerjaan panel LVMDP" />

                                <div>
                                    <label for="mutation_notes" class="form-label">Catatan Tambahan</label>
                                    <textarea name="notes" id="mutation_notes" rows="2" class="form-control"></textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-white border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Mutasi</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endpush
    @endcan
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const editModal = document.querySelector('#editItemModal');
            const mutationModal = document.querySelector('#mutationModal');

            editModal?.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const form = document.querySelector('#editItemForm');

                form.action = button.dataset.action;
                form.querySelector('#edit_sku_code').value = button.dataset.skuCode || '';
                form.querySelector('#edit_item_name').value = button.dataset.itemName || '';
                form.querySelector('#edit_category').value = button.dataset.category || '';
                form.querySelector('#edit_unit').value = button.dataset.unitValue || 'pcs';
                form.querySelector('#edit_rack').value = button.dataset.rack || '';
                form.querySelector('#edit_condition_note').value = button.dataset.note || '';
            });

            mutationModal?.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                const form = document.querySelector('#mutationForm');

                form.action = button.dataset.action;
                form.querySelector('#mutation-subtitle').textContent = `${button.dataset.sku} · ${button.dataset.name}`;
                form.querySelector('#mutation-stock').textContent = `${button.dataset.stock} ${button.dataset.unit}`;
                form.querySelector('#mutation_rack').value = button.dataset.rack || '';
                form.querySelector('input[name="quantity"]').value = '';
                form.querySelector('input[name="purpose"]').value = '';
                form.querySelector('#mutation_notes').value = '';
            });
        });
    </script>
@endpush
