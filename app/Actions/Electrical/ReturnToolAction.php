<?php

namespace App\Actions\Electrical;

use App\Enums\BorrowStatusEnum;
use App\Enums\ReturnConditionEnum;
use App\Models\BorrowTransaction;
use App\Models\ElectricalTool;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ReturnToolAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(BorrowTransaction $borrow, array $data, User $user): BorrowTransaction
    {
        return DB::transaction(function () use ($borrow, $data, $user): BorrowTransaction {
            /** @var BorrowTransaction $locked */
            $locked = BorrowTransaction::query()
                ->whereKey($borrow->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === BorrowStatusEnum::RETURNED) {
                throw ValidationException::withMessages([
                    'condition' => 'Transaksi peminjaman ini sudah dikembalikan.',
                ]);
            }

            /** @var ElectricalTool $tool */
            $tool = ElectricalTool::query()
                ->whereKey($locked->tool_id)
                ->lockForUpdate()
                ->firstOrFail();

            $condition = ReturnConditionEnum::from($data['condition']);
            $photo = $data['photo'] ?? null;
            $photoPath = null;

            if ($photo instanceof UploadedFile) {
                $photoPath = $photo->store('returns', 'public');
            }

            if ($condition === ReturnConditionEnum::GOOD) {
                $newAvailable = min($tool->total_stock, $tool->available_stock + $locked->quantity);
                $tool->forceFill(['available_stock' => $newAvailable])->save();
            }

            $locked->forceFill([
                'status' => BorrowStatusEnum::RETURNED,
                'returned_at' => now(),
                'return_condition' => $condition,
                'return_photo_path' => $photoPath ?? $locked->return_photo_path,
                'return_notes' => $data['notes'] ?? null,
                'returned_to' => $user->id,
            ])->save();

            app(AuditLogger::class)->record(
                'electrical',
                'tool_returned',
                "{$locked->borrower?->name} mengembalikan {$locked->tool?->tool_name} ({$condition->label()})",
                $locked,
                [
                    'tool_code' => $locked->tool?->tool_code,
                    'quantity' => $locked->quantity,
                    'condition' => $condition->value,
                    'returned_at' => $locked->returned_at?->toDateTimeString(),
                ],
                $user,
            );

            return $locked->load(['tool', 'borrower', 'returnedTo']);
        });
    }
}
