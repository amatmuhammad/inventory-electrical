@extends('layouts.app')

@section('title', 'Peminjaman Saya')

@section('content')
    @php
        use App\Enums\ReturnConditionEnum;
    @endphp

    <div class="ei-page-header">
        <div>
            <div class="ei-eyebrow">Operasional Elektrikal</div>
            <h1>Peminjaman Saya</h1>
            <p class="mb-0 text-secondary">Pantau hitung mundur alat yang kamu pinjam dan kembalikan tepat waktu.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('electrical.tools.index') }}" class="btn btn-primary">
                <i class="ti ti-plus me-1"></i> Pinjam Alat
            </a>
            <a href="{{ route('electrical.borrows.index') }}" class="btn btn-white border">
                <i class="ti ti-users me-1"></i> Direktori Peminjam
            </a>
        </div>
    </div>

    <div class="row row-cols-2 row-cols-lg-3 g-4 mb-6">
        <div class="col"><div class="card card-lg h-100"><div class="card-body ei-stat">
            <div class="d-flex align-items-center gap-3"><span class="ei-stat-icon" data-tone="info"><i class="ti ti-hand-stop"></i></span><span class="ei-stat-label">Pinjaman Aktif</span></div>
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
    </div>

    <div class="row row-cols-1 row-cols-lg-2 g-4 mb-6">
        @forelse ($active as $borrow)
            <div class="col">
                <div class="card card-lg h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                            <div class="min-w-0">
                                <div class="mono fw-bold">{{ $borrow->tool?->tool_code }}</div>
                                <h5 class="mb-1">{{ $borrow->tool?->tool_name }}</h5>
                                <div class="text-secondary small">{{ $borrow->quantity }} unit · {{ $borrow->purpose_location }}</div>
                            </div>
                            <span class="ei-pill flex-shrink-0" data-tone="{{ $borrow->countdownTone() }}"
                                data-countdown="{{ $borrow->dueAtIso() }}">{{ $borrow->countdownLabel() }}</span>
                        </div>

                        <div class="row g-2 small mb-4">
                            <div class="col-6">
                                <div class="ei-hint">Mulai Dipinjam</div>
                                <div class="mono">{{ $borrow->borrowed_at->translatedFormat('d M Y H:i') }}</div>
                            </div>
                            <div class="col-6">
                                <div class="ei-hint">Batas Kembali</div>
                                <div class="mono fw-semibold">{{ $borrow->return_due_at->translatedFormat('d M Y H:i') }}</div>
                            </div>
                            <div class="col-12">
                                <div class="ei-hint">Status</div>
                                <span class="ei-pill" data-tone="{{ $borrow->effectiveStatus()->tone() }}">
                                    {{ $borrow->effectiveStatus()->label() }}
                                </span>
                            </div>
                        </div>

                        @if ($borrow->borrowPhotoUrl())
                            <a href="{{ $borrow->borrowPhotoUrl() }}" target="_blank" rel="noopener"
                                class="d-inline-flex align-items-center gap-2 small text-decoration-none mb-3">
                                <img src="{{ $borrow->borrowPhotoUrl() }}" alt="Foto alat {{ $borrow->tool?->tool_name }}"
                                    class="rounded-2 border" style="width:56px;height:56px;object-fit:cover">
                                <span>Lihat foto saat dipinjam</span>
                            </a>
                        @endif

                        <div class="d-flex flex-wrap gap-2">
                            @can('borrow.return')
                                <button type="button" class="btn btn-success" data-bs-toggle="modal"
                                    data-bs-target="#returnBorrowModal"
                                    data-action="{{ route('electrical.borrows.return', $borrow) }}"
                                    data-tool="{{ $borrow->tool?->tool_name }}"
                                    data-quantity="{{ $borrow->quantity }}">
                                    <i class="ti ti-arrow-back-up me-1"></i> Kembalikan
                                </button>
                            @endcan
                            @can('borrow.create')
                                <button type="button" class="btn btn-white border" data-bs-toggle="modal"
                                    data-bs-target="#extendBorrowModal"
                                    data-action="{{ route('electrical.borrows.extend', $borrow) }}"
                                    data-tool="{{ $borrow->tool?->tool_name }}"
                                    data-due="{{ $borrow->return_due_at->copy()->addDay()->format('Y-m-d\TH:i') }}">
                                    <i class="ti ti-calendar-plus me-1"></i> Perpanjang
                                </button>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card card-lg">
                    <div class="card-body">
                        <x-ui.empty-state icon="tools" title="Belum ada peminjaman aktif"
                            description="Pilih alat dari katalog untuk mulai meminjam.">
                            <a href="{{ route('electrical.tools.index') }}" class="btn btn-primary btn-sm">Buka Katalog</a>
                        </x-ui.empty-state>
                    </div>
                </div>
            </div>
        @endforelse
    </div>

    <div class="card card-lg">
        <div class="card-header border-bottom px-4 py-3">
            <h5 class="mb-0"><i class="ti ti-history me-1"></i> Riwayat Pengembalian</h5>
        </div>
        <div class="table-responsive">
            <table class="table ei-table align-middle">
                <thead>
                    <tr>
                        <th>Alat</th>
                        <th class="d-none d-md-table-cell">Lokasi / Proyek</th>
                        <th>Jumlah</th>
                        <th>Dikembalikan</th>
                        <th>Kondisi</th>
                        <th class="d-none d-md-table-cell">Diterima Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $borrow)
                        <tr>
                            <td>
                                <div class="mono small fw-semibold">{{ $borrow->tool?->tool_code }}</div>
                                <div class="small">{{ $borrow->tool?->tool_name }}</div>
                            </td>
                            <td class="small text-secondary d-none d-md-table-cell">{{ $borrow->purpose_location }}</td>
                            <td class="mono small">{{ $borrow->quantity }} unit</td>
                            <td class="small">{{ $borrow->returned_at?->translatedFormat('d M Y H:i') }}</td>
                            <td>
                                <span class="ei-pill" data-tone="{{ $borrow->return_condition?->tone() ?? 'secondary' }}">
                                    {{ $borrow->return_condition?->label() ?? '-' }}
                                </span>
                            </td>
                            <td class="small d-none d-md-table-cell">{{ $borrow->returnedTo?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-ui.empty-state icon="history" title="Belum ada riwayat pengembalian" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('borrow.return')
        @push('modals')
            <div class="modal fade" id="returnBorrowModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" id="returnBorrowForm" enctype="multipart/form-data">
                            @csrf
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title mb-0">Kembalikan Alat</h5>
                                    <small class="text-secondary" id="return-tool-subtitle"></small>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <label class="form-label">Kondisi Alat Saat Kembali</label>
                                <div class="d-flex flex-column gap-2 mb-3">
                                    @foreach (ReturnConditionEnum::cases() as $condition)
                                        <label class="d-flex gap-3 align-items-start p-2 border rounded-3">
                                            <input class="form-check-input mt-1" type="radio" name="condition"
                                                value="{{ $condition->value }}" @checked($condition === ReturnConditionEnum::GOOD) required>
                                            <span>
                                                <span class="d-block fw-semibold small">{{ $condition->label() }}</span>
                                                <span class="d-block text-secondary" style="font-size:.75rem">{{ $condition->description() }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="mb-3">
                                    <label for="return_notes" class="form-label">Catatan <span class="text-danger">*</span></label>
                                    <textarea name="notes" id="return_notes" rows="2" class="form-control" required
                                        placeholder="Wajib isi kondisi fisik, kelengkapan, atau keterangan lain"></textarea>
                                </div>
                                <div>
                                    <label for="return_photo" class="form-label">Foto Bukti Pengembalian <span class="text-danger">*</span></label>
                                    <input type="file" name="photo" id="return_photo" accept="image/*" capture="environment" class="form-control" required>
                                    <div class="form-text">Wajib ambil foto kondisi alat saat dikembalikan. JPG, PNG, atau WEBP maksimal 4 MB.</div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-white border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-success">Konfirmasi Pengembalian</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endpush
    @endcan

    @can('borrow.create')
        @push('modals')
            <div class="modal fade" id="extendBorrowModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" id="extendBorrowForm">
                            @csrf
                            @method('PATCH')
                            <div class="modal-header">
                                <div>
                                    <h5 class="modal-title mb-0">Perpanjang Waktu</h5>
                                    <small class="text-secondary" id="extend-tool-subtitle"></small>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <x-ui.input name="return_due_at" id="extend_due_at" label="Batas Kembali Baru"
                                    type="datetime-local" required />
                                <div class="alert alert-info border-0 small mb-0">
                                    Pengingat H-1 dan H-0 akan dijadwalkan ulang setelah perpanjangan.
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-white border" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary">Simpan Perpanjangan</button>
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
            const returnModal = document.querySelector('#returnBorrowModal');
            const returnForm = document.querySelector('#returnBorrowForm');
            const extendModal = document.querySelector('#extendBorrowModal');
            const extendForm = document.querySelector('#extendBorrowForm');

            returnModal?.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                returnForm.action = button.dataset.action;
                document.querySelector('#return-tool-subtitle').textContent =
                    `${button.dataset.tool} · ${button.dataset.quantity} unit`;
            });

            extendModal?.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                extendForm.action = button.dataset.action;
                document.querySelector('#extend-tool-subtitle').textContent = button.dataset.tool;
                document.querySelector('#extend_due_at').value = button.dataset.due || '';
            });
        });
    </script>
@endpush
