<?php

namespace App\Notifications\Concerns;

use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

trait SendsWebPush
{
    public function toWebPush(object $notifiable, ?Notification $notification = null): WebPushMessage
    {
        $data = $this->toArray($notifiable);
        $level = $data['level'] ?? 'info';

        return (new WebPushMessage)
            ->title((string) ($data['title'] ?? 'E-Inventory'))
            ->body((string) ($data['message'] ?? ''))
            ->icon(asset('assets/images/favicon/android-icon-192x192.png'))
            ->badge(asset('assets/images/favicon/favicon-96x96.png'))
            ->tag((string) ($data['type'] ?? 'e-inventory'))
            ->renotify()
            ->data([
                'url' => $data['url'] ?? url('/'),
                'level' => $level,
            ])
            ->options([
                'TTL' => 3600,
                'urgency' => $level === 'danger' ? 'high' : 'normal',
            ]);
    }
}
