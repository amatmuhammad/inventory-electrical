<?php

namespace App\Notifications;

use App\Notifications\Concerns\SendsWebPush;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;

class AccountLockedNotification extends Notification
{
    use Queueable, SendsWebPush;

    public function __construct(public int $minutes = 15) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database', WebPushChannel::class];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Peringatan Keamanan: Akun E-Inventory Terkunci')
            ->greeting("Halo {$notifiable->name},")
            ->line("Akun Anda terkunci sementara selama {$this->minutes} menit karena 5 percobaan login gagal.")
            ->line('Jika ini bukan Anda, segera hubungi Super Admin dan ganti password setelah akun terbuka kembali.')
            ->action('Buka E-Inventory', url('/login'))
            ->salutation('Tim Keamanan E-Inventory');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Akun terkunci sementara',
            'message' => "Akun Anda terkunci {$this->minutes} menit karena percobaan login gagal berulang.",
            'type' => 'security',
            'level' => 'danger',
            'url' => url('/login'),
        ];
    }
}
