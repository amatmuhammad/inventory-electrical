<?php

namespace App\Actions\Warehouse;

use App\Models\Container;
use App\Models\ContainerItem;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class StoreContainerItemAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Container $container, array $data, User $user): ContainerItem
    {
        return DB::transaction(function () use ($container, $data, $user): ContainerItem {
            $data['container_id'] = $container->id;
            $data['quantity_current'] = $data['quantity_initial'];

            $item = ContainerItem::create($data);

            StockMutation::create([
                'container_item_id' => $item->id,
                'type' => 'IN',
                'quantity' => $item->quantity_initial,
                'before_stock' => 0,
                'after_stock' => $item->quantity_current,
                'rack_location_to' => $item->rack_location,
                'purpose' => 'Stok awal kontainer',
                'handled_by' => $user->id,
            ]);

            app(AuditLogger::class)->record(
                'warehouse',
                'item_created',
                "Barang {$item->sku_code} ditambahkan ke kontainer {$container->container_number}",
                $item,
                [
                    'container_number' => $container->container_number,
                    'sku_code' => $item->sku_code,
                    'quantity' => $item->quantity_initial,
                ],
            );

            return $item;
        });
    }
}
