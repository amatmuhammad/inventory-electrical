<?php

namespace App\Http\Controllers\Electrical;

use App\Actions\Electrical\StoreElectricalToolAction;
use App\Actions\Electrical\UpdateElectricalToolAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Electrical\StoreElectricalToolRequest;
use App\Http\Requests\Electrical\UpdateElectricalToolRequest;
use App\Models\BorrowTransaction;
use App\Models\ElectricalTool;
use App\Services\AuditLogger;
use App\Services\QrCodeService;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ElectricalToolController extends Controller
{
    public function index(Request $request): View
    {
        $tools = ElectricalTool::query()
            ->withCount('activeBorrowings')
            ->withSum('activeBorrowings as borrowed_quantity', 'quantity')
            ->search($request->string('q')->toString())
            ->status($request->string('status')->toString())
            ->when($request->filled('category'), fn ($query) => $query->where('category', $request->string('category')))
            ->orderBy('tool_name')
            ->paginate(PerPage::resolve($request, 12))
            ->withQueryString();

        return view('electrical.tools.index', [
            'tools' => $tools,
            'categories' => ElectricalTool::query()
                ->whereNotNull('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'stats' => [
                'tools' => ElectricalTool::count(),
                'stock' => (int) ElectricalTool::sum('total_stock'),
                'available' => (int) ElectricalTool::sum('available_stock'),
                'active' => BorrowTransaction::active()->count(),
                'overdue' => BorrowTransaction::overdue()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('electrical.tools.create');
    }

    public function store(StoreElectricalToolRequest $request, StoreElectricalToolAction $action): RedirectResponse
    {
        $tool = $action->handle($request->validated(), $request->user());

        return redirect()
            ->route('electrical.tools.show', $tool)
            ->with('status', "Alat {$tool->tool_name} berhasil ditambahkan.");
    }

    public function show(ElectricalTool $tool, QrCodeService $qrCode): View
    {
        $tool->load([
            'activeBorrowings' => fn ($query) => $query->with('borrower')->orderBy('return_due_at'),
            'borrowTransactions' => fn ($query) => $query->with('borrower')->latest()->limit(10),
        ]);

        return view('electrical.tools.show', [
            'tool' => $tool,
            'qrSvg' => $qrCode->svg($tool->tool_code, 200),
        ]);
    }

    public function edit(ElectricalTool $tool): View
    {
        return view('electrical.tools.edit', compact('tool'));
    }

    public function update(UpdateElectricalToolRequest $request, ElectricalTool $tool, UpdateElectricalToolAction $action): RedirectResponse
    {
        $action->handle($tool, $request->validated(), $request->user());

        return redirect()
            ->route('electrical.tools.show', $tool)
            ->with('status', 'Data alat berhasil diperbarui.');
    }

    public function destroy(ElectricalTool $tool): RedirectResponse
    {
        if ($tool->activeBorrowings()->exists()) {
            return back()->with('error', 'Alat masih dipinjam dan tidak dapat dihapus.');
        }

        $name = $tool->tool_name;
        $tool->delete();

        app(AuditLogger::class)->record(
            'electrical',
            'tool_deleted',
            "Alat {$tool->tool_code} dihapus dari katalog",
            $tool,
            ['tool_name' => $name, 'tool_code' => $tool->tool_code],
        );

        return redirect()
            ->route('electrical.tools.index')
            ->with('status', "Alat {$name} dihapus.");
    }

    public function labels(QrCodeService $qrCode): View
    {
        $tools = ElectricalTool::query()->orderBy('tool_code')->get();

        $qrcodes = $tools->mapWithKeys(
            fn (ElectricalTool $tool): array => [$tool->id => $qrCode->svg($tool->tool_code, 180)]
        );

        return view('electrical.tools.labels', compact('tools', 'qrcodes'));
    }
}
