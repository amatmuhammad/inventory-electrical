<?php

namespace App\Models;

use App\Enums\BorrowStatusEnum;
use App\Enums\ReturnConditionEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BorrowTransaction extends Model
{
    use HasFactory, HasUuids;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'tool_id',
        'borrower_id',
        'quantity',
        'purpose_location',
        'borrowed_at',
        'return_due_at',
        'returned_at',
        'status',
        'return_condition',
        'borrow_photo_path',
        'return_photo_path',
        'return_notes',
        'returned_to',
        'reminded_h1_at',
        'reminded_h0_at',
        'reminded_overdue_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'borrowed_at' => 'datetime',
            'return_due_at' => 'datetime',
            'returned_at' => 'datetime',
            'status' => BorrowStatusEnum::class,
            'return_condition' => ReturnConditionEnum::class,
            'reminded_h1_at' => 'datetime',
            'reminded_h0_at' => 'datetime',
            'reminded_overdue_at' => 'datetime',
        ];
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(ElectricalTool::class, 'tool_id')->withTrashed();
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(User::class, 'borrower_id');
    }

    public function returnedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'returned_to');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', BorrowStatusEnum::activeValues());
    }

    public function scopeDueSoon(Builder $query, int $hours = 24): Builder
    {
        return $query->active()
            ->where('return_due_at', '>', now())
            ->where('return_due_at', '<=', now()->addHours($hours));
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()->where('return_due_at', '<', now());
    }

    public function isActive(): bool
    {
        return in_array($this->status, [BorrowStatusEnum::BORROWED, BorrowStatusEnum::OVERDUE], true);
    }

    public function isOverdue(): bool
    {
        return $this->isActive() && $this->return_due_at->isPast();
    }

    public function remainingSeconds(): int
    {
        return $this->return_due_at->getTimestamp() - now()->getTimestamp();
    }

    public function countdownTone(): string
    {
        return match (true) {
            $this->isOverdue() => 'danger',
            $this->remainingSeconds() <= 86400 => 'warning',
            default => 'success',
        };
    }

    public function dueAlertLevel(): ?string
    {
        return match (true) {
            $this->isOverdue() => 'danger',
            $this->remainingSeconds() <= 86400 => 'warning',
            default => null,
        };
    }

    public function countdownLabel(): string
    {
        if ($this->status === BorrowStatusEnum::RETURNED) {
            return 'Sudah dikembalikan';
        }

        $overdue = $this->isOverdue();
        $seconds = abs($this->remainingSeconds());
        $minutes = intdiv($seconds, 60);
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $remainingMinutes = $minutes % 60;

        $parts = [];

        if ($days > 0) {
            $parts[] = "{$days} Hari";
        }

        if ($hours > 0) {
            $parts[] = "{$hours} Jam";
        }

        if ($days === 0 && $remainingMinutes > 0) {
            $parts[] = "{$remainingMinutes} Menit";
        }

        if ($parts === []) {
            $parts[] = 'Kurang dari 1 Menit';
        }

        return ($overdue ? 'Terlambat ' : 'Sisa ').implode(' ', $parts);
    }

    public function borrowPhotoUrl(): ?string
    {
        return $this->borrow_photo_path
            ? Storage::disk('public')->url($this->borrow_photo_path)
            : null;
    }

    public function returnPhotoUrl(): ?string
    {
        return $this->return_photo_path
            ? Storage::disk('public')->url($this->return_photo_path)
            : null;
    }

    public function dueAtIso(): string
    {
        return $this->return_due_at->toIso8601String();
    }

    public function borrowedAtIso(): string
    {
        return $this->borrowed_at->toIso8601String();
    }

    public function effectiveStatus(): BorrowStatusEnum
    {
        if ($this->status !== BorrowStatusEnum::RETURNED && $this->return_due_at->isPast()) {
            return BorrowStatusEnum::OVERDUE;
        }

        return $this->status;
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }
}
