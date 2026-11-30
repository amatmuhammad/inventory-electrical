<?php

namespace App\Http\Controllers\Warehouse;

use App\Http\Controllers\Controller;
use App\Models\Container;
use App\Models\ContainerItem;
use App\Support\PerPage;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockItemController extends Controller
{
    public function index(Request $request): View
    {
        $items = ContainerItem::query()
            ->with('container')
            ->search($request->string('q')->toString())
            ->rack($request->string('rack')->toString())
            ->when($request->filled('container'), fn ($query) => $query->where('container_id', $request->string('container')))
            ->when($request->string('stock')->toString() === 'low', fn ($query) => $query->whereRaw('quantity_initial > 0 AND (quantity_current / quantity_initial) <= 0.25'))
            ->orderBy('rack_location')
            ->orderBy('item_name')
            ->paginate(PerPage::resolve($request, 15))
            ->withQueryString();

        return view('warehouse.items.index', [
            'items' => $items,
            'containers' => Container::orderBy('container_number')->get(['id', 'container_number']),
            'racks' => ContainerItem::query()
                ->whereNotNull('rack_location')
                ->distinct()
                ->orderBy('rack_location')
                ->pluck('rack_location'),
            'stats' => [
                'skus' => ContainerItem::count(),
                'stock' => (int) ContainerItem::sum('quantity_current'),
                'low' => ContainerItem::whereRaw('quantity_initial > 0 AND (quantity_current / quantity_initial) <= 0.25')->count(),
                'empty' => ContainerItem::where('quantity_current', 0)->count(),
            ],
        ]);
    }
}
