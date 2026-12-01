@extends('layouts.app')

@section('title', 'Katalog Alat Kelistrikan')

@section('content')
    @php
        use App\Enums\ToolStatusEnum;
    @endphp

    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Operasional Elektrikal</div>
            <h1>Katalog Alat Kelistrikan</h1>
            <p class="mb-0 text-secondary">Cek ketersediaan alat, pinjam unit, dan pantau peminjam aktif.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('electrical.borrows.index') }}" class="btn btn-white border">
                <i class="ti ti-users me-1"></i> Alat Dipinjam
            </a>
            @can('electrical.manage')
                <a href="{{ route('electrical.tools.labels') }}" class="btn btn-white border">
                    <i class="ti ti-qrcode me-1"></i> Cetak Label QR
                </a>
                <a href="{{ route('electrical.tools.create') }}" class="btn btn-primary">
                    <i class="ti ti-plus me-1"></i> Tambah Alat
                </a>
            @endcan
        </div>
    </div>

    <div class="row row-cols-2 row-cols-lg-3 row-cols-xl-5 g-4 mb-6">
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="warning"><i class="ti ti-tools"></i></span><span class="ei-stat-label">Total Alat</span></div>
            <div class="ei-stat-value">{{ number_format($stats['tools']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon"><i class="ti ti-stack-2"></i></span><span class="ei-stat-label">Total Stok</span></div>
            <div class="ei-stat-value">{{ number_format($stats['stock']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="success"><i class="ti ti-circle-check"></i></span><span class="ei-stat-label">Tersedia</span></div>
            <div class="ei-stat-value">{{ number_format($stats['available']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="info"><i class="ti ti-clock"></i></span><span class="ei-stat-label">Sedang Dipinjam</span></div>
            <div class="ei-stat-value">{{ number_format($stats['active']) }}</div>
        </div></div></div>
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="danger"><i class="ti ti-alert-triangle"></i></span><span class="ei-stat-label">Terlambat</span></div>
            <div class="ei-stat-value">{{ number_format($stats['overdue']) }}</div>
        </div></div></div>
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <form method="GET" class="row g-2 align-items-end">
                @if (request()->filled('per_page'))
                    <input type="hidden" name="per_page" value="{{ request('per_page') }}">
                @endif
                <div class="col-md-5">
                    <label class="form-label" for="q">Cari alat</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control"
                        placeholder="Kode, nama, merek, nomor seri">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="category">Kategori</label>
                    <select name="category" id="category" class="form-select">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="status">Status</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Semua status</option>
                        @foreach (ToolStatusEnum::options() as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="ti ti-search"></i></button>
                    <a href="{{ route('electrical.tools.index') }}" class="btn btn-white border"><i class="ti ti-refresh"></i></a>
                </div>
            </form>
        </div>

        @include('partials.table-toolbar', ['paginator' => $tools])

        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>Kode / Alat</th>
                        <th class="d-none d-md-table-cell">Kategori</th>
                        <th class="d-none d-md-table-cell">Status</th>
                        <th>Stok Tersedia</th>
                        <th class="d-none d-lg-table-cell">Kalibrasi Berikutnya</th>
                        <th class="text-end d-none d-md-table-cell">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tools as $tool)
                        <tr>
                            <td>
                                <a href="{{ route('electrical.tools.show', $tool) }}"
                                    class="mono fw-bold text-decoration-none d-block">{{ $tool->tool_code }}</a>
                                <div class="small">{{ $tool->tool_name }}</div>
                                <div class="text-muted" style="font-size:.72rem">
                                    {{ $tool->brand_model ?: 'Tanpa merek' }}
                                    @if ($tool->serial_number)
                                        · SN {{ $tool->serial_number }}
                                    @endif
                                </div>
                                <div class="d-md-none mt-1">
                                    <span class="ei-pill" data-tone="{{ $tool->status->tone() }}">
                                        <i class="ti ti-{{ $tool->status->icon() }}"></i> {{ $tool->status->shortLabel() }}
                                    </span>
                                </div>
                                <div class="d-md-none d-flex flex-wrap gap-1 mt-2">
                                    @can('borrow.create')
                                        @if ($tool->isBorrowable())
                                            <button type="button" class="btn btn-sm btn-primary" title="Pinjam alat"
                                                data-bs-toggle="modal" data-bs-target="#borrowToolModal"
                                                data-tool-id="{{ $tool->id }}"
                                                data-tool-code="{{ $tool->tool_code }}"
                                                data-tool-name="{{ $tool->tool_name }}"
                                                data-tool-stock="{{ $tool->available_stock }}">
                                                <i class="ti ti-hand-stop"></i> Pinjam
                                            </button>
                                        @endif
                                    @endcan
                                    <a href="{{ route('electrical.tools.show', $tool) }}"
                                        class="btn btn-sm btn-white border"><i class="ti ti-eye"></i> Detail</a>
                                    @can('electrical.manage')
                                        <a href="{{ route('electrical.tools.edit', $tool) }}"
                                            class="btn btn-sm btn-white border"><i class="ti ti-edit"></i></a>
                                    @endcan
                                </div>
                            </td>
                            <td class="small text-secondary d-none d-md-table-cell">{{ $tool->category ?: '-' }}</td>
                            <td class="d-none d-md-table-cell">
                                <span class="ei-pill" data-tone="{{ $tool->status->tone() }}">
                                    <i class="ti ti-{{ $tool->status->icon() }}"></i> {{ $tool->status->shortLabel() }}
                                </span>
                            </td>
                            <td style="min-width:96px">
                                <div class="d-flex justify-content-between mb-1">
                                    <span class="mono small fw-semibold">{{ $tool->available_stock }} / {{ $tool->total_stock }}</span>
                                    <span class="small text-secondary">unit</span>
                                </div>
                                <div class="ei-stockbar" data-tone="{{ $tool->stockTone() }}">
                                    <span style="width: {{ max(3, $tool->availabilityPercentage()) }}%"></span>
                                </div>
                                @if ($tool->borrowed_quantity)
                                    <div class="text-muted mt-1" style="font-size:.7rem">{{ $tool->borrowed_quantity }} unit sedang dipinjam</div>
                                @endif
                            </td>
                            <td class="small text-secondary d-none d-lg-table-cell">
                                {{ $tool->next_calibration_date?->translatedFormat('d M Y') ?: '-' }}
                            </td>
                            <td class="text-end d-none d-md-table-cell">
                                <div class="d-flex justify-content-end gap-1">
                                    @can('borrow.create')
                                        @if ($tool->isBorrowable())
                                            <button type="button" class="btn btn-sm btn-primary" title="Pinjam alat"
                                                data-bs-toggle="modal" data-bs-target="#borrowToolModal"
                                                data-tool-id="{{ $tool->id }}"
                                                data-tool-code="{{ $tool->tool_code }}"
                                                data-tool-name="{{ $tool->tool_name }}"
                                                data-tool-stock="{{ $tool->available_stock }}">
                                                <i class="ti ti-hand-stop"></i>
                                            </button>
                                        @endif
                                    @endcan
                                    <a href="{{ route('electrical.tools.show', $tool) }}"
                                        class="btn btn-sm btn-white border" title="Detail"><i class="ti ti-eye"></i></a>
                                    @can('electrical.manage')
                                        <a href="{{ route('electrical.tools.edit', $tool) }}"
                                            class="btn btn-sm btn-white border" title="Edit"><i class="ti ti-edit"></i></a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-ui.empty-state icon="tools" title="Belum ada alat"
                                    description="Tambahkan alat kelistrikan untuk mulai mencatat peminjaman." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($tools->hasPages())
            <div class="card-footer border-top bg-transparent px-4 py-3">{{ $tools->links() }}</div>
        @endif
    </div>

    @can('borrow.create')
        @push('modals')
            <div class="modal fade" id="borrowToolModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('electrical.borrows.store') }}" id="borrowToolForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="tool_id" id="borrow_tool_id">
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title mb-0">Pinjam Alat</h5>
                                    <small class="text-secondary" id="borrow-tool-subtitle"></small>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="alert alert-info border-0 small d-flex justify-content-between">
                                    <span>Stok tersedia</span>
                                    <span class="mono fw-bold" id="borrow-tool-stock"></span>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <x-ui.input name="quantity" label="Jumlah Pinjam" type="number" min="1" value="1" required />
                                    </div>
                                    <div class="col-md-8">
                                        <x-ui.input name="return_due_at" id="borrow_due_at" label="Estimasi Waktu Kembali"
                                            type="datetime-local" required />
                                    </div>
                                    <div class="col-12">
                                        <div class="d-flex flex-wrap gap-2 mb-3">
                                            <button type="button" class="btn btn-sm btn-white border" data-due-preset="6">Hari ini +6 jam</button>
                                            <button type="button" class="btn btn-sm btn-white border" data-due-preset="24">Besok</button>
                                            <button type="button" class="btn btn-sm btn-white border" data-due-preset="72">3 Hari</button>
                                            <button type="button" class="btn btn-sm btn-white border" data-due-preset="168">1 Minggu</button>
                                        </div>
                                        <x-ui.input name="purpose_location" label="Lokasi Proyek / Keperluan"
                                            placeholder="Contoh: Panel LVMDP Gedung B" required />
                                    </div>
                                    <div class="col-12">
                                        <label for="borrow_photo" class="form-label">Foto Alat Saat Dipinjam <span class="text-danger">*</span></label>
                                        <input type="file" name="photo" id="borrow_photo" class="form-control"
                                            accept="image/*" capture="environment" required>
                                        <div class="form-text">Wajib ambil foto kondisi alat sebelum dibawa. JPG, PNG, atau WEBP maksimal 4 MB.</div>
                                    </div>
                                </div>

                                <div class="alert alert-warning border-0 small mb-0">
                                    <i class="ti ti-bell me-1"></i>
                                    Sistem mengirim pengingat otomatis 24 jam dan 2 jam sebelum tenggat.
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-white border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Konfirmasi Peminjaman</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endpush
    @endcan
@endsection

@push('scripts')
    @can('borrow.create')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const modal = document.querySelector('#borrowToolModal');
                const form = document.querySelector('#borrowToolForm');
                const dueInput = document.querySelector('#borrow_due_at');

                function setDue(hours) {
                    const date = new Date(Date.now() + hours * 3600 * 1000);
                    const offset = date.getTimezoneOffset() * 60000;
                    dueInput.value = new Date(date.getTime() - offset).toISOString().slice(0, 16);
                }

                setDue(24);

                modal?.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    document.querySelector('#borrow_tool_id').value = button.dataset.toolId || '';
                    document.querySelector('#borrow-tool-subtitle').textContent = `${button.dataset.toolCode} · ${button.dataset.toolName}`;
                    document.querySelector('#borrow-tool-stock').textContent = `${button.dataset.toolStock || 0} unit`;
                    form.querySelector('input[name="quantity"]').max = button.dataset.toolStock || 1;
                    form.querySelector('input[name="quantity"]').value = 1;
                });

                document.querySelectorAll('[data-due-preset]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        setDue(Number(button.dataset.duePreset));
                    });
                });
            });
        </script>
    @endcan
@endpush
