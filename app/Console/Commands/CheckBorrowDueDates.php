<?php

namespace App\Console\Commands;

use App\Enums\BorrowStatusEnum;
use App\Models\BorrowTransaction;
use App\Models\User;
use App\Notifications\BorrowDueSoonNotification;
use App\Notifications\BorrowOverdueEscalationNotification;
use App\Notifications\BorrowOverdueNotification;
use App\Notifications\BorrowUrgentDueNotification;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class CheckBorrowDueDates extends Command
{
    protected $signature = 'borrows:check-due-dates';

    protected $description = 'Kirim pengingat H-1, H-0, dan eskalasi keterlambatan peminjaman alat';

    public function handle(): int
    {
        $now = now();
        $h1 = 0;
        $h0 = 0;
        $overdue = 0;
        $escalated = 0;

        BorrowTransaction::query()
            ->with(['tool', 'borrower'])
            ->where('status', BorrowStatusEnum::BORROWED)
            ->where('return_due_at', '>', $now->copy()->addHours(2))
            ->where('return_due_at', '<=', $now->copy()->addDay())
            ->whereNull('reminded_h1_at')
            ->chunkById(100, function ($borrows) use (&$h1): void {
                foreach ($borrows as $borrow) {
                    $borrow->borrower?->notify(new BorrowDueSoonNotification($borrow));
                    $borrow->forceFill(['reminded_h1_at' => now()])->saveQuietly();
                    $h1++;
                }
            });

        BorrowTransaction::query()
            ->with(['tool', 'borrower'])
            ->where('status', BorrowStatusEnum::BORROWED)
            ->where('return_due_at', '>', $now)
            ->where('return_due_at', '<=', $now->copy()->addHours(2))
            ->whereNull('reminded_h0_at')
            ->chunkById(100, function ($borrows) use (&$h0): void {
                foreach ($borrows as $borrow) {
                    $borrow->borrower?->notify(new BorrowUrgentDueNotification($borrow));
                    $borrow->forceFill(['reminded_h0_at' => now()])->saveQuietly();
                    $h0++;
                }
            });

        $heads = User::query()
            ->role(['kadiv_elektrikal', 'kadiv_gudang'])
            ->get();

        BorrowTransaction::query()
            ->with(['tool', 'borrower'])
            ->whereIn('status', BorrowStatusEnum::activeValues())
            ->where('return_due_at', '<', $now)
            ->whereNull('reminded_overdue_at')
            ->chunkById(100, function ($borrows) use ($heads, &$overdue, &$escalated): void {
                foreach ($borrows as $borrow) {
                    $borrow->forceFill([
                        'status' => BorrowStatusEnum::OVERDUE,
                        'reminded_overdue_at' => now(),
                    ])->saveQuietly();

                    $borrow->borrower?->notify(new BorrowOverdueNotification($borrow));

                    app(AuditLogger::class)->record(
                        'electrical',
                        'borrow_overdue',
                        "Peminjaman {$borrow->tool?->tool_name} melewati batas waktu",
                        $borrow,
                        [
                            'borrower_id' => $borrow->borrower_id,
                            'return_due_at' => optional($borrow->return_due_at)->toIso8601String(),
                        ],
                        null,
                        false,
                    );

                    if ($heads->isNotEmpty()) {
                        Notification::send($heads, new BorrowOverdueEscalationNotification($borrow));
                        $escalated++;
                    }

                    $overdue++;
                }
            });

        $this->info("Pengingat H-1: {$h1}, H-0: {$h0}, overdue: {$overdue}, eskalasi: {$escalated}.");

        return self::SUCCESS;
    }
}
