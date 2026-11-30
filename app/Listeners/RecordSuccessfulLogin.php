<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

class RecordSuccessfulLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->saveQuietly();

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('last_activity', '<', now()->subMinutes(config('session.lifetime', 30))->timestamp)
            ->delete();

        app(AuditLogger::class)->record(
            'auth',
            'login',
            "Login berhasil: {$user->name}",
            $user,
            ['email' => $user->email, 'role' => $user->primaryRoleLabel()],
            $user,
        );
    }
}
