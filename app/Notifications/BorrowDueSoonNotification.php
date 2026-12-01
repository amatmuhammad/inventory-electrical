<?php

namespace App\Notifications;

use App\Models\BorrowTransaction;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\Concerns\SendsWebPush;
use App\Notifications\Messages\WhatsAppMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushChannel;

class BorrowDueSoonNotification extends Notification implements ShouldQueue
{
    use Queueable, SendsWebPush;

    public function __construct(public BorrowTransaction $borrow)
    {
        $this->borrow->loadMissing(['tool', 'borrower']);
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return array_values(array_filter([
            'database',
            WebPushChannel::class,
            'mail',
            WhatsAppChannel::availableFor($notifiable) ? WhatsAppChannel::class : null,
        ]));
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Pengingat H-1: Alat E-Inventory Jatuh Tempo Besok')
            ->greeting("Halo {$notifiable->name},")
            ->line("Peminjaman {$this->borrow->quantity} unit {$this->borrow->tool?->tool_name} akan jatuh tempo pada {$this->borrow->return_due_at->translatedFormat('d F Y H:i')}.")
            ->line("Lokasi/keperluan: {$this->borrow->purpose_location}")
            ->line('Silakan kembalikan alat atau ajukan perpanjangan sebelum tenggat.')
            ->action('Buka Peminjaman Saya', route('electrical.borrows.mine'))
            ->salutation('Tim E-Inventory');
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        $borrow = $this->borrow;

        return WhatsAppMessage::create(implode("\n", [
            '⏰ *Pengingat H-1 E-Inventory*',
            '',
            "Halo {$notifiable->name},",
            "Peminjaman *{$borrow->quantity} unit {$borrow->tool?->tool_name}* akan jatuh tempo *{$borrow->return_due_at->translatedFormat('d M Y H:i')}*.",
            "Lokasi/keperluan: {$borrow->purpose_location}",
            'Kembalikan alat atau ajukan perpanjangan sebelum tenggat.',
            '',
            'Detail: '.route('electrical.borrows.mine'),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Pengingat H-1',
            'message' => "{$this->borrow->tool?->tool_name} harus dikembalikan {$this->borrow->return_due_at->diffForHumans()}.",
            'type' => 'borrow',
            'level' => 'warning',
            'url' => route('electrical.borrows.mine'),
        ];
    }
}
