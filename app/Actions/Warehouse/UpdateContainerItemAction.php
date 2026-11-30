<?php

namespace App\Actions\Warehouse;

use App\Models\ContainerItem;
use App\Models\User;
use App\Services\AuditLogger;

class UpdateContainerItemAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(ContainerItem $item, array $data, User $user): ContainerItem
    {
        $before = $item->only(['sku_code', 'item_name', 'category', 'unit', 'rack_location', 'condition_note']);

        $item->update($data);

        app(AuditLogger::class)->record(
            'warehouse',
            'item_updated',
            "Data barang {$item->sku_code} diperbarui",
            $item,
            ['old' => $before, 'attributes' => $item->only(array_keys($before))],
            $user,
        );

        return $item->refresh();
    }
}
