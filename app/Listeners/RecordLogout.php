<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Logout;

class RecordLogout
{
    public function handle(Logout $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        app(AuditLogger::class)->record(
            'auth',
            'logout',
            "Logout: {$event->user->name}",
            $event->user,
            ['email' => $event->user->email],
            $event->user,
        );
    }
}
