<?php

namespace App\Models;

use App\Enums\StockMutationTypeEnum;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMutation extends Model
{
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'container_item_id',
        'type',
        'quantity',
        'before_stock',
        'after_stock',
        'rack_location_from',
        'rack_location_to',
        'purpose',
        'notes',
        'handled_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMutationTypeEnum::class,
            'quantity' => 'integer',
            'before_stock' => 'integer',
            'after_stock' => 'integer',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(ContainerItem::class, 'container_item_id')->withTrashed();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function signedQuantity(): int
    {
        return match ($this->type) {
            StockMutationTypeEnum::IN => $this->after_stock - $this->before_stock,
            StockMutationTypeEnum::OUT => -1 * ($this->before_stock - $this->after_stock),
            StockMutationTypeEnum::ADJUSTMENT => $this->after_stock - $this->before_stock,
        };
    }

    public function deltaLabel(): string
    {
        $delta = $this->signedQuantity();

        return ($delta > 0 ? '+' : '').$delta;
    }

    public function deltaTone(): string
    {
        return match (true) {
            $this->signedQuantity() > 0 => 'success',
            $this->signedQuantity() < 0 => 'danger',
            default => 'secondary',
        };
    }
}
