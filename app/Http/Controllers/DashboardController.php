<?php

namespace App\Http\Controllers;

use App\Enums\BorrowStatusEnum;
use App\Enums\ContainerStatusEnum;
use App\Enums\ToolStatusEnum;
use App\Models\BorrowTransaction;
use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\ElectricalTool;
use App\Models\StockMutation;
use App\Services\DivisionScope;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DivisionScope $scope): View
    {
        $user = $request->user();
        $showWarehouse = $scope->includesWarehouse($user);
        $showElectrical = $scope->includesElectrical($user);
        $stats = [];

        if ($showWarehouse) {
            $stats['containers_month'] = Container::whereMonth('arrival_date', now()->month)
                ->whereYear('arrival_date', now()->year)
                ->count();
            $stats['pending_verification'] = Container::where('status', ContainerStatusEnum::DRAFT)->count();
            $stats['total_containers'] = Container::count();
            $stats['skus'] = ContainerItem::count();
            $stats['stock'] = (int) ContainerItem::sum('quantity_current');
            $stats['low_stock'] = ContainerItem::whereRaw('quantity_initial > 0 AND (quantity_current / quantity_initial) <= 0.25')->count();
            $stats['mutations_today'] = StockMutation::whereDate('created_at', today())->count();
        }

        if ($showElectrical) {
            $stats['tools'] = ElectricalTool::count();
            $stats['tool_units'] = (int) ElectricalTool::sum('total_stock');
            $stats['available_units'] = (int) ElectricalTool::sum('available_stock');
            $stats['maintenance_tools'] = ElectricalTool::where('status', ToolStatusEnum::MAINTENANCE)->count();
            $stats['borrowed_units'] = (int) BorrowTransaction::active()->sum('quantity');
            $stats['due_soon'] = BorrowTransaction::dueSoon(24)->count();
            $stats['overdue'] = BorrowTransaction::overdue()->count();
        }

        $recentContainers = $showWarehouse
            ? Container::query()->withCount('items')->latest('arrival_date')->limit(5)->get()
            : collect();

        $recentMutations = $showWarehouse
            ? StockMutation::query()->with(['item.container', 'handler'])->latest()->limit(6)->get()
            : collect();

        $lowStockItems = $showWarehouse
            ? ContainerItem::query()
                ->with('container')
                ->whereRaw('quantity_initial > 0 AND (quantity_current / quantity_initial) <= 0.25')
                ->orderByRaw('(quantity_current / quantity_initial) asc')
                ->limit(5)
                ->get()
            : collect();

        $rackSummary = $showWarehouse
            ? ContainerItem::query()
                ->whereNotNull('rack_location')
                ->selectRaw('rack_location, COUNT(*) as items, SUM(quantity_current) as stock')
                ->groupBy('rack_location')
                ->orderBy('rack_location')
                ->limit(6)
                ->get()
            : collect();

        $urgentBorrows = $showElectrical
            ? BorrowTransaction::query()
                ->with(['tool', 'borrower'])
                ->whereIn('status', BorrowStatusEnum::activeValues())
                ->where('return_due_at', '<=', now()->addDay())
                ->orderByRaw('CASE WHEN return_due_at < ? THEN 0 ELSE 1 END', [now()])
                ->orderBy('return_due_at')
                ->limit(6)
                ->get()
            : collect();

        $recentActivities = $user->can('audit.view')
            ? Activity::query()->with('causer')->latest()->limit(6)->get()
            : collect();

        return view('dashboard.index', compact(
            'user',
            'stats',
            'showWarehouse',
            'showElectrical',
            'scope',
            'recentContainers',
            'recentMutations',
            'lowStockItems',
            'recentActivities',
            'rackSummary',
            'urgentBorrows',
        ));
    }
}
