<?php

namespace App\Models;

use App\Enums\ContainerStatusEnum;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Container extends Model
{
    use Auditable, HasFactory, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'container_number',
        'seal_number',
        'arrival_date',
        'supplier_name',
        'delivery_note_number',
        'manifest_doc_path',
        'status',
        'notes',
        'created_by',
        'verified_by',
        'verified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'arrival_date' => 'datetime',
            'verified_at' => 'datetime',
            'status' => ContainerStatusEnum::class,
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ContainerItem::class);
    }

    public function stockMutations(): HasManyThrough
    {
        return $this->hasManyThrough(StockMutation::class, ContainerItem::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), function (Builder $query) use ($term): void {
            $query->where(function (Builder $query) use ($term): void {
                $query->where('container_number', 'like', "%{$term}%")
                    ->orWhere('seal_number', 'like', "%{$term}%")
                    ->orWhere('supplier_name', 'like', "%{$term}%")
                    ->orWhere('delivery_note_number', 'like', "%{$term}%");
            });
        });
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $query->when(
            filled($status) && ContainerStatusEnum::tryFrom($status),
            fn (Builder $query) => $query->where('status', $status)
        );
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        return match ($eventName) {
            'created' => "Kontainer {$this->container_number} ditambahkan",
            'updated' => "Kontainer {$this->container_number} diperbarui",
            'deleted' => "Kontainer {$this->container_number} dihapus",
            default => "Kontainer {$this->container_number} {$eventName}",
        };
    }
}
