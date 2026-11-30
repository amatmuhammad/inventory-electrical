@auth
    @php
        $dueAlerts = auth()->user()
            ->borrowTransactions()
            ->with('tool')
            ->active()
            ->where('return_due_at', '<=', now()->addDay())
            ->orderBy('return_due_at')
            ->get();
    @endphp

    @if ($dueAlerts->isNotEmpty())
        @php
            $overdue = $dueAlerts->first(fn ($borrow) => $borrow->isOverdue());
            $first = $dueAlerts->first();
            $isOverdue = $overdue !== null;
            $message = $isOverdue
                ? "Peminjaman terlambat: {$overdue->tool?->tool_name} — {$overdue->countdownLabel()}."
                : "Pengingat: {$first->tool?->tool_name} harus segera dikembalikan — {$first->countdownLabel()}.";
        @endphp

        <div class="alert {{ $isOverdue ? 'alert-danger' : 'alert-warning' }} border-0 d-flex flex-wrap align-items-center justify-content-between gap-2 py-3 mb-4"
            style="position:sticky;top:0;z-index:5;border-left:4px solid {{ $isOverdue ? '#dc2626' : '#d97706' }} !important">
            <div class="d-flex align-items-center gap-2">
                <i class="ti ti-{{ $isOverdue ? 'alert-triangle' : 'clock-exclamation' }} fs-5"></i>
                <span class="small fw-semibold">{{ $message }}</span>
                @if ($dueAlerts->count() > 1)
                    <span class="badge text-bg-light">{{ $dueAlerts->count() }} peminjaman</span>
                @endif
            </div>
            <a href="{{ route('electrical.borrows.mine') }}" class="btn btn-sm {{ $isOverdue ? 'btn-danger' : 'btn-warning' }}">
                {{ $isOverdue ? 'Kembalikan Sekarang' : 'Lihat Peminjaman' }}
            </a>
        </div>
    @endif
@endauth
