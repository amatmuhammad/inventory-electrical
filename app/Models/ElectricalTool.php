<?php

namespace App\Models;

use App\Enums\BorrowStatusEnum;
use App\Enums\ToolStatusEnum;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ElectricalTool extends Model
{
    use Auditable, HasFactory, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tool_code',
        'tool_name',
        'brand_model',
        'serial_number',
        'category',
        'total_stock',
        'available_stock',
        'status',
        'next_calibration_date',
        'image_path',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_stock' => 'integer',
            'available_stock' => 'integer',
            'status' => ToolStatusEnum::class,
            'next_calibration_date' => 'date',
        ];
    }

    public function borrowTransactions(): HasMany
    {
        return $this->hasMany(BorrowTransaction::class, 'tool_id');
    }

    public function activeBorrowings(): HasMany
    {
        return $this->borrowTransactions()->whereIn('status', BorrowStatusEnum::activeValues());
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when(filled($term), function (Builder $query) use ($term): void {
            $query->where(function (Builder $query) use ($term): void {
                $query->where('tool_code', 'like', "%{$term}%")
                    ->orWhere('tool_name', 'like', "%{$term}%")
                    ->orWhere('brand_model', 'like', "%{$term}%")
                    ->orWhere('serial_number', 'like', "%{$term}%")
                    ->orWhere('category', 'like', "%{$term}%");
            });
        });
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $query->when(
            filled($status) && ToolStatusEnum::tryFrom($status),
            fn (Builder $query) => $query->where('status', $status)
        );
    }

    public function availabilityPercentage(): int
    {
        if ($this->total_stock <= 0) {
            return 0;
        }

        return (int) round(($this->available_stock / $this->total_stock) * 100);
    }

    public function stockTone(): string
    {
        return match (true) {
            $this->status !== ToolStatusEnum::AVAILABLE => $this->status->tone(),
            $this->available_stock <= 0 => 'danger',
            $this->availabilityPercentage() <= 25 => 'warning',
            default => 'success',
        };
    }

    public function isBorrowable(): bool
    {
        return $this->status === ToolStatusEnum::AVAILABLE && $this->available_stock > 0;
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    protected function activityModule(): string
    {
        return 'electrical';
    }

    public function getDescriptionForEvent(string $eventName): string
    {
        return match ($eventName) {
            'created' => "Alat {$this->tool_code} ditambahkan",
            'updated' => "Data alat {$this->tool_code} diperbarui",
            'deleted' => "Alat {$this->tool_code} dihapus",
            default => "Alat {$this->tool_code} {$eventName}",
        };
    }
}
