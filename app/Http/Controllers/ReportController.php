<?php

namespace App\Http\Controllers;

use App\Exports\BorrowsExport;
use App\Exports\ContainersExport;
use App\Exports\StockItemsExport;
use App\Reports\ReportQueries;
use App\Services\DivisionScope;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ReportController extends Controller
{
    /**
     * @var array<string, array{label: string, module: string}>
     */
    private const TYPES = [
        'containers' => ['label' => 'Inventaris Kontainer', 'module' => 'warehouse'],
        'stock' => ['label' => 'Stok Opname', 'module' => 'warehouse'],
        'borrows' => ['label' => 'Histori Peminjaman', 'module' => 'electrical'],
    ];

    public function index(Request $request, DivisionScope $scope): View
    {
        [$from, $to] = $this->period($request);
        $user = $request->user();

        $canWarehouse = $user->can('warehouse.view') && $scope->includesWarehouse($user);
        $canElectrical = $user->can('electrical.view') && $scope->includesElectrical($user);

        $summary = [
            'containers' => $canWarehouse ? ReportQueries::containers($from, $to)->count() : null,
            'stock' => $canWarehouse ? ReportQueries::stock($to)->count() : null,
            'borrows' => $canElectrical ? ReportQueries::borrows($from, $to)->count() : null,
        ];

        return view('reports.index', [
            'from' => $from,
            'to' => $to,
            'summary' => $summary,
            'canWarehouse' => $canWarehouse,
            'canElectrical' => $canElectrical,
            'scopeLabel' => $scope->label($scope->current($user)),
        ]);
    }

    public function export(Request $request, string $type, string $format, DivisionScope $scope): Response
    {
        abort_unless(array_key_exists($type, self::TYPES), 404);
        abort_unless(in_array($format, ['xlsx', 'pdf'], true), 404);

        $user = $request->user();
        $this->authorizeType($type, $user->can('warehouse.view') && $scope->includesWarehouse($user), $user->can('electrical.view') && $scope->includesElectrical($user));

        [$from, $to] = $this->period($request);
        $filename = "laporan-{$type}-{$from->format('Ymd')}-{$to->format('Ymd')}";

        if ($format === 'xlsx') {
            return Excel::download($this->excelExport($type, $from, $to), $filename.'.xlsx');
        }

        return Pdf::loadView("reports.pdf.{$type}", [
            'from' => $from,
            'to' => $to,
            'rows' => $this->reportRows($type, $from, $to),
            'summary' => $this->summary($type, $from, $to),
            'scopeLabel' => $scope->label($scope->current($user)),
            'generatedBy' => $user->name,
        ])->setPaper('a4', 'landscape')->download($filename.'.pdf');
    }

    private function authorizeType(string $type, bool $canWarehouse, bool $canElectrical): void
    {
        $allowed = self::TYPES[$type]['module'] === 'warehouse' ? $canWarehouse : $canElectrical;

        abort_unless($allowed, 403);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(Request $request): array
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $from = Carbon::parse($request->date('from') ?? now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->date('to') ?? now())->endOfDay();

        if ($from->greaterThan($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        return [$from, $to];
    }

    private function excelExport(string $type, Carbon $from, Carbon $to): FromQuery
    {
        return match ($type) {
            'containers' => new ContainersExport($from, $to),
            'stock' => new StockItemsExport($to),
            'borrows' => new BorrowsExport($from, $to),
        };
    }

    /**
     * @return Collection<int, mixed>
     */
    private function reportRows(string $type, Carbon $from, Carbon $to): Collection
    {
        return match ($type) {
            'containers' => ReportQueries::containers($from, $to)->get(),
            'stock' => ReportQueries::stock($to)->get(),
            'borrows' => ReportQueries::borrows($from, $to)->get(),
        };
    }

    /**
     * @return array<string, int>
     */
    private function summary(string $type, Carbon $from, Carbon $to): array
    {
        return match ($type) {
            'containers' => [
                'total' => ReportQueries::containers($from, $to)->count(),
                'items' => (int) ReportQueries::containers($from, $to)->withCount('items')->get()->sum('items_count'),
                'completed' => ReportQueries::containers($from, $to)->where('status', 'COMPLETED')->count(),
                'draft' => ReportQueries::containers($from, $to)->where('status', 'DRAFT')->count(),
            ],
            'stock' => [
                'total' => ReportQueries::stock($to)->count(),
                'initial' => (int) ReportQueries::stock($to)->sum('quantity_initial'),
                'current' => (int) ReportQueries::stock($to)->sum('quantity_current'),
            ],
            'borrows' => [
                'total' => ReportQueries::borrows($from, $to)->count(),
                'active' => ReportQueries::borrows($from, $to)->whereIn('status', ['BORROWED', 'OVERDUE'])->count(),
                'overdue' => ReportQueries::borrows($from, $to)->where('return_due_at', '<', now())
                    ->whereIn('status', ['BORROWED', 'OVERDUE'])->count(),
                'returned' => ReportQueries::borrows($from, $to)->where('status', 'RETURNED')->count(),
            ],
        };
    }
}
