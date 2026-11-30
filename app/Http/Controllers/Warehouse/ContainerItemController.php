<?php

namespace App\Http\Controllers\Warehouse;

use App\Actions\Warehouse\StoreContainerItemAction;
use App\Actions\Warehouse\UpdateContainerItemAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Warehouse\StoreContainerItemRequest;
use App\Http\Requests\Warehouse\UpdateContainerItemRequest;
use App\Models\Container;
use App\Models\ContainerItem;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContainerItemController extends Controller
{
    public function store(
        StoreContainerItemRequest $request,
        Container $container,
        StoreContainerItemAction $action
    ): RedirectResponse {
        $item = $action->handle($container, $request->validated(), $request->user());

        return back()->with('status', "Barang {$item->item_name} berhasil ditambahkan.");
    }

    public function update(
        UpdateContainerItemRequest $request,
        Container $container,
        ContainerItem $item,
        UpdateContainerItemAction $action
    ): RedirectResponse {
        abort_unless($item->container_id === $container->id, 404);

        $action->handle($item, $request->validated(), $request->user());

        return back()->with('status', 'Data barang berhasil diperbarui.');
    }

    public function destroy(Request $request, Container $container, ContainerItem $item): RedirectResponse
    {
        abort_unless($item->container_id === $container->id, 404);

        $name = $item->item_name;
        $item->delete();

        app(AuditLogger::class)->record(
            'warehouse',
            'item_deleted',
            "Barang {$item->sku_code} dihapus dari kontainer {$container->container_number}",
            $container,
            ['sku_code' => $item->sku_code, 'item_name' => $name],
            $request->user(),
        );

        return back()->with('status', "Barang {$name} dihapus.");
    }
}
