<?php

namespace App\Http\Controllers\Electrical;

use App\Actions\Electrical\BorrowToolAction;
use App\Actions\Electrical\ExtendBorrowDueDateAction;
use App\Actions\Electrical\ReturnToolAction;
use App\Enums\BorrowStatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Electrical\BorrowToolRequest;
use App\Http\Requests\Electrical\ExtendBorrowRequest;
use App\Http\Requests\Electrical\ReturnBorrowRequest;
use App\Models\BorrowTransaction;
use App\Models\ElectricalTool;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class BorrowController extends Controller
{
    public function index(Request $request): View
    {
        $borrows = BorrowTransaction::query()
            ->with(['tool', 'borrower'])
            ->active()
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = $request->string('q');

                $query->where(function ($query) use ($term): void {
                    $query->where('purpose_location', 'like', "%{$term}%")
                        ->orWhereHas('tool', fn ($query) => $query
                            ->where('tool_name', 'like', "%{$term}%")
                            ->orWhere('tool_code', 'like', "%{$term}%"))
                        ->orWhereHas('borrower', fn ($query) => $query
                            ->where('name', 'like', "%{$term}%")
                            ->orWhere('employee_id', 'like', "%{$term}%"));
                });
            })
            ->when($request->string('due')->toString() === 'overdue', fn ($query) => $query->where('return_due_at', '<', now()))
            ->when($request->string('due')->toString() === 'soon', fn ($query) => $query
                ->where('return_due_at', '>=', now())
                ->where('return_due_at', '<=', now()->addDay()))
            ->when($request->string('due')->toString() === 'safe', fn ($query) => $query->where('return_due_at', '>', now()->addDay()))
            ->orderByRaw('CASE WHEN return_due_at < ? THEN 0 WHEN return_due_at <= ? THEN 1 ELSE 2 END', [now(), now()->addDay()])
            ->orderBy('return_due_at')
            ->paginate(PerPage::resolve($request, 12))
            ->withQueryString();

        return view('electrical.borrows.index', [
            'borrows' => $borrows,
            'stats' => [
                'active' => BorrowTransaction::active()->count(),
                'overdue' => BorrowTransaction::overdue()->count(),
                'due_soon' => BorrowTransaction::dueSoon()->count(),
                'borrowers' => BorrowTransaction::active()->distinct('borrower_id')->count('borrower_id'),
            ],
        ]);
    }

    public function mine(Request $request): View
    {
        $user = $request->user();

        $active = $user->borrowTransactions()
            ->with('tool')
            ->active()
            ->orderBy('return_due_at')
            ->get();

        $history = $user->borrowTransactions()
            ->with(['tool', 'returnedTo'])
            ->where('status', BorrowStatusEnum::RETURNED)
            ->latest('returned_at')
            ->limit(10)
            ->get();

        return view('electrical.borrows.mine', [
            'active' => $active,
            'history' => $history,
            'tools' => ElectricalTool::query()
                ->where('status', 'AVAILABLE')
                ->where('available_stock', '>', 0)
                ->orderBy('tool_name')
                ->get(),
            'stats' => [
                'active' => $active->count(),
                'overdue' => $active->filter(fn (BorrowTransaction $borrow) => $borrow->isOverdue())->count(),
                'due_soon' => $active->filter(fn (BorrowTransaction $borrow) => ! $borrow->isOverdue() && $borrow->remainingSeconds() <= 86400)->count(),
            ],
        ]);
    }

    public function store(BorrowToolRequest $request, BorrowToolAction $action): RedirectResponse
    {
        $borrow = $action->handle($request->validated(), $request->user());

        return redirect()
            ->route('electrical.borrows.mine')
            ->with('status', "{$borrow->tool?->tool_name} berhasil dipinjam. Jangan lupa kembalikan sebelum tenggat.");
    }

    public function returnTool(ReturnBorrowRequest $request, BorrowTransaction $borrow, ReturnToolAction $action): RedirectResponse
    {
        $this->authorizeAccess($request, $borrow);

        $action->handle($borrow, $request->validated(), $request->user());

        return redirect()
            ->route('electrical.borrows.mine')
            ->with('status', 'Alat berhasil dikembalikan.');
    }

    public function extend(ExtendBorrowRequest $request, BorrowTransaction $borrow, ExtendBorrowDueDateAction $action): RedirectResponse
    {
        $this->authorizeAccess($request, $borrow);

        $action->handle($borrow, Carbon::parse($request->validated('return_due_at')), $request->user());

        return redirect()
            ->route('electrical.borrows.mine')
            ->with('status', 'Tenggat pengembalian berhasil diperpanjang.');
    }

    private function authorizeAccess(Request $request, BorrowTransaction $borrow): void
    {
        $user = $request->user();

        abort_unless(
            $borrow->borrower_id === $user->id || $user->can('borrow.view_all'),
            403,
            'Anda tidak berhak mengubah transaksi peminjaman ini.'
        );
    }
}
