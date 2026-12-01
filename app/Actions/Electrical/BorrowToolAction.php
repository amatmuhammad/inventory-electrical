<?php

namespace App\Actions\Electrical;

use App\Enums\BorrowStatusEnum;
use App\Enums\ToolStatusEnum;
use App\Models\BorrowTransaction;
use App\Models\ElectricalTool;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BorrowToolAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, User $user): BorrowTransaction
    {
        return DB::transaction(function () use ($data, $user): BorrowTransaction {
            /** @var ElectricalTool $tool */
            $tool = ElectricalTool::query()
                ->whereKey($data['tool_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($tool->status !== ToolStatusEnum::AVAILABLE) {
                throw ValidationException::withMessages([
                    'tool_id' => "Alat {$tool->tool_name} sedang tidak dapat dipinjam ({$tool->status->shortLabel()}).",
                ]);
            }

            $quantity = (int) $data['quantity'];

            if ($quantity < 1) {
                throw ValidationException::withMessages([
                    'quantity' => 'Jumlah pinjam minimal 1 unit.',
                ]);
            }

            if ($tool->available_stock < $quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tersedia tidak mencukupi. Sisa {$tool->available_stock} unit.",
                ]);
            }

            $dueAt = Carbon::parse($data['return_due_at']);

            if ($dueAt->isPast()) {
                throw ValidationException::withMessages([
                    'return_due_at' => 'Waktu pengembalian harus setelah waktu sekarang.',
                ]);
            }

            $photo = $data['photo'] ?? null;
            $borrowPhotoPath = $photo instanceof UploadedFile
                ? $photo->store('borrows', 'public')
                : null;

            $tool->decrement('available_stock', $quantity);

            $borrow = BorrowTransaction::create([
                'tool_id' => $tool->id,
                'borrower_id' => $user->id,
                'quantity' => $quantity,
                'purpose_location' => $data['purpose_location'],
                'borrowed_at' => now(),
                'return_due_at' => $dueAt,
                'status' => BorrowStatusEnum::BORROWED,
                'borrow_photo_path' => $borrowPhotoPath,
            ]);

            app(AuditLogger::class)->record(
                'electrical',
                'tool_borrowed',
                "{$user->name} meminjam {$quantity} unit {$tool->tool_name}",
                $borrow,
                [
                    'tool_code' => $tool->tool_code,
                    'tool_name' => $tool->tool_name,
                    'quantity' => $quantity,
                    'return_due_at' => $dueAt->toDateTimeString(),
                    'purpose_location' => $borrow->purpose_location,
                ],
                $user,
            );

            return $borrow->load(['tool', 'borrower']);
        });
    }
}
