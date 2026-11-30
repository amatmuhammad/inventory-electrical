<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\AccountLockedNotification;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;

class RecordFailedLogin
{
    public function handle(Failed $event): void
    {
        $user = $event->user;
        $email = $event->credentials['email'] ?? null;

        if ($user instanceof User) {
            $attempts = $user->failed_login_attempts + 1;
            $locked = $attempts >= 5;

            $user->forceFill([
                'failed_login_attempts' => $locked ? 0 : $attempts,
                'locked_until' => $locked ? now()->addMinutes(15) : $user->locked_until,
            ])->saveQuietly();

            if ($locked) {
                $user->notify(new AccountLockedNotification());
            }

            app(AuditLogger::class)->record(
                'auth',
                'login_failed',
                $locked
                    ? "Akun {$user->name} terkunci setelah 5 percobaan login gagal"
                    : "Percobaan login gagal untuk {$user->email} ({$attempts}/5)",
                $user,
                ['email' => $user->email, 'attempt' => $attempts, 'locked' => $locked],
                $user,
            );

            return;
        }

        if (filled($email)) {
            app(AuditLogger::class)->record(
                'auth',
                'login_failed',
                "Percobaan login gagal untuk email tidak terdaftar: {$email}",
                null,
                ['email' => $email],
            );
        }
    }
}
