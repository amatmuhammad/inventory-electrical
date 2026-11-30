<?php

namespace App\Actions\Warehouse;

use App\Enums\StockMutationTypeEnum;
use App\Models\ContainerItem;
use App\Models\StockMutation;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordStockMutationAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(ContainerItem $item, array $data, User $user): StockMutation
    {
        return DB::transaction(function () use ($item, $data, $user): StockMutation {
            /** @var ContainerItem $lockedItem */
            $lockedItem = ContainerItem::query()
                ->whereKey($item->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $type = StockMutationTypeEnum::from($data['type']);
            $quantity = (int) $data['quantity'];
            $before = $lockedItem->quantity_current;

            $after = match ($type) {
                StockMutationTypeEnum::IN => $before + $quantity,
                StockMutationTypeEnum::OUT => $before - $quantity,
                StockMutationTypeEnum::ADJUSTMENT => $quantity,
            };

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak mencukupi. Stok saat ini {$before} {$lockedItem->unit}.",
                ]);
            }

            if (in_array($type, [StockMutationTypeEnum::IN, StockMutationTypeEnum::OUT], true) && $quantity < 1) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah mutasi minimal 1.',
                ]);
            }

            $rackLocation = $data['rack_location'] ?? null;

            $update = ['quantity_current' => $after];

            if ($type === StockMutationTypeEnum::IN && filled($rackLocation)) {
                $update['rack_location'] = $rackLocation;
            }

            $lockedItem->update($update);

            $mutation = StockMutation::create([
                'container_item_id' => $lockedItem->id,
                'type' => $type,
                'quantity' => $quantity,
                'before_stock' => $before,
                'after_stock' => $after,
                'rack_location_from' => $lockedItem->wasChanged('rack_location') ? $lockedItem->getOriginal('rack_location') : $lockedItem->rack_location,
                'rack_location_to' => $type === StockMutationTypeEnum::IN ? ($rackLocation ?: $lockedItem->rack_location) : null,
                'purpose' => $data['purpose'] ?? null,
                'notes' => $data['notes'] ?? null,
                'handled_by' => $user->id,
            ]);

            app(AuditLogger::class)->record(
                'warehouse',
                'stock_mutation',
                "Mutasi {$type->label()} {$lockedItem->sku_code}: {$before} → {$after} {$lockedItem->unit}",
                $mutation,
                [
                    'sku_code' => $lockedItem->sku_code,
                    'type' => $type->value,
                    'quantity' => $quantity,
                    'before_stock' => $before,
                    'after_stock' => $after,
                    'purpose' => $data['purpose'] ?? null,
                ],
                $user,
            );

            return $mutation;
        });
    }
}
