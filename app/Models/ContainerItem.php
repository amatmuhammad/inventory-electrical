<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContainerItem extends Model
{
    use Auditable, HasFactory, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'container_id',
        'sku_code',
        'item_name',
        'category',
        'quantity_initial',
        'quantity_current',
        'unit',
        'rack_location',
        'condition_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity_initial' => 'integer',
            'quantity_current' => 'integer',
        ];
    }

    public function container(): BelongsTo
    {
        return $this->belongsTo(Container::class);
    }

    public function mutations(): HasMany
    {
        return $this->hasMany(StockMutation::class)->latest();
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), function (Builder $query) use ($term): void {
            $query->where(function (Builder $query) use ($term): void {
                $query->where('sku_code', 'like', "%{$term}%")
                    ->orWhere('item_name', 'like', "%{$term}%")
                    ->orWhere('category', 'like', "%{$term}%")
                    ->orWhere('rack_location', 'like', "%{$term}%");
            });
        });
    }

    public function scopeRack(Builder $query, ?string $rack): Builder
    {
        return $query->when(filled($rack), fn (Builder $query) => $query->where('rack_location', $rack));
    }

    public function stockPercentage(): int
    {
        if ($this->quantity_initial <= 0) {
            return 0;
        }

        return (int) round(($this->quantity_current / $this->quantity_initial) * 100);
    }

    public function stockTone(): string
    {
        return match (true) {
            $this->quantity_current <= 0 => 'danger',
            $this->stockPercentage() <= 25 => 'warning',
            default => 'success',
        };
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        return match ($eventName) {
            'created' => "Barang {$this->sku_code} ditambahkan ke kontainer",
            'updated' => "Data barang {$this->sku_code} diperbarui",
            'deleted' => "Barang {$this->sku_code} dihapus dari kontainer",
            default => "Barang {$this->sku_code} {$eventName}",
        };
    }

    protected function activityModule(): string
    {
        return 'warehouse';
    }
}
