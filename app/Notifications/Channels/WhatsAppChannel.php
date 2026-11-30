<?php

namespace App\Notifications\Channels;

use App\Notifications\Messages\WhatsAppMessage;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Notifications\Notification;
use InvalidArgumentException;

class WhatsAppChannel
{
    public function __construct(private WhatsAppGateway $gateway) {}

    public static function availableFor(object $notifiable): bool
    {
        return app(WhatsAppGateway::class)->enabled()
            && filled($notifiable->phone_number ?? null);
    }

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toWhatsApp')) {
            throw new InvalidArgumentException('Notifikasi tidak memiliki method toWhatsApp().');
        }

        $message = $notification->toWhatsApp($notifiable);

        if (! $message instanceof WhatsAppMessage) {
            throw new InvalidArgumentException('toWhatsApp() harus mengembalikan WhatsAppMessage.');
        }

        $this->gateway->send($notifiable->phone_number ?? null, $message->content);
    }
}
