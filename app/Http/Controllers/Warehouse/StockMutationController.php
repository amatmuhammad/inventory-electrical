<?php

namespace App\Http\Controllers\Warehouse;

use App\Actions\Warehouse\RecordStockMutationAction;
use App\Enums\StockMutationTypeEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Warehouse\StoreStockMutationRequest;
use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\StockMutation;
use App\Support\PerPage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockMutationController extends Controller
{
    public function index(Request $request): View
    {
        $mutations = StockMutation::query()
            ->with(['item.container', 'handler'])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $term = $request->string('q');

                $query->whereHas('item', function ($query) use ($term): void {
                    $query->where('sku_code', 'like', "%{$term}%")
                        ->orWhere('item_name', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('type'), fn ($query) => $query->where('type', $request->string('type')))
            ->when($request->filled('container'), fn ($query) => $query->whereHas(
                'item',
                fn ($query) => $query->where('container_id', $request->string('container'))
            ))
            ->latest()
            ->paginate(PerPage::resolve($request, 20))
            ->withQueryString();

        return view('warehouse.mutations.index', [
            'mutations' => $mutations,
            'types' => StockMutationTypeEnum::cases(),
            'containers' => Container::orderBy('container_number')->get(['id', 'container_number']),
            'stats' => [
                'today' => StockMutation::whereDate('created_at', today())->count(),
                'in' => StockMutation::where('type', StockMutationTypeEnum::IN)
                    ->whereMonth('created_at', now()->month)
                    ->sum('quantity'),
                'out' => StockMutation::where('type', StockMutationTypeEnum::OUT)
                    ->whereMonth('created_at', now()->month)
                    ->sum('quantity'),
                'adjust' => StockMutation::where('type', StockMutationTypeEnum::ADJUSTMENT)
                    ->whereMonth('created_at', now()->month)
                    ->count(),
            ],
        ]);
    }

    public function store(
        StoreStockMutationRequest $request,
        Container $container,
        ContainerItem $item,
        RecordStockMutationAction $action
    ): RedirectResponse {
        abort_unless($item->container_id === $container->id, 404);

        $mutation = $action->handle($item, $request->validated(), $request->user());

        return back()->with(
            'status',
            "Mutasi {$mutation->type->label()} untuk {$item->item_name} berhasil dicatat."
        );
    }
}
