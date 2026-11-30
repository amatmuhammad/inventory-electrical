<?php

namespace App\Actions\Electrical;

use App\Enums\BorrowStatusEnum;
use App\Models\BorrowTransaction;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExtendBorrowDueDateAction
{
    public function handle(BorrowTransaction $borrow, Carbon $newDueAt, User $user): BorrowTransaction
    {
        return DB::transaction(function () use ($borrow, $newDueAt, $user): BorrowTransaction {
            /** @var BorrowTransaction $locked */
            $locked = BorrowTransaction::query()
                ->whereKey($borrow->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === BorrowStatusEnum::RETURNED) {
                throw ValidationException::withMessages([
                    'return_due_at' => 'Transaksi yang sudah dikembalikan tidak dapat diperpanjang.',
                ]);
            }

            if ($newDueAt->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'return_due_at' => 'Batas waktu baru harus setelah waktu sekarang.',
                ]);
            }

            if ($newDueAt->lessThanOrEqualTo($locked->return_due_at)) {
                throw ValidationException::withMessages([
                    'return_due_at' => 'Batas waktu baru harus lebih lama dari tenggat saat ini.',
                ]);
            }

            $oldDue = $locked->return_due_at;

            $locked->forceFill([
                'return_due_at' => $newDueAt,
                'status' => BorrowStatusEnum::BORROWED,
                'reminded_h1_at' => null,
                'reminded_h0_at' => null,
                'reminded_overdue_at' => null,
            ])->save();

            app(AuditLogger::class)->record(
                'electrical',
                'borrow_extended',
                "Tenggat peminjaman {$locked->tool?->tool_name} diperpanjang",
                $locked,
                [
                    'tool_code' => $locked->tool?->tool_code,
                    'old_due_at' => $oldDue->toDateTimeString(),
                    'new_due_at' => $newDueAt->toDateTimeString(),
                ],
                $user,
            );

            return $locked->refresh()->load(['tool', 'borrower']);
        });
    }
}
