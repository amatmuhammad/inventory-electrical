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

class BorrowUrgentDueNotification extends Notification implements ShouldQueue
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
            ->subject('Pengingat H-0: Alat E-Inventory Segera Jatuh Tempo')
            ->greeting("Halo {$notifiable->name},")
            ->line("Waktu peminjaman {$this->borrow->tool?->tool_name} tersisa kurang dari 2 jam.")
            ->line("Batas kembali: {$this->borrow->return_due_at->translatedFormat('d F Y H:i')}.")
            ->line('Segera kembalikan alat atau ajukan perpanjangan.')
            ->action('Buka Peminjaman Saya', route('electrical.borrows.mine'))
            ->salutation('Tim E-Inventory');
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        $borrow = $this->borrow;

        return WhatsAppMessage::create(implode("\n", [
            '⌛ *Pengingat H-0 E-Inventory*',
            '',
            "Halo {$notifiable->name},",
            "Waktu peminjaman *{$borrow->tool?->tool_name}* tersisa kurang dari 2 jam.",
            "Batas kembali: *{$borrow->return_due_at->translatedFormat('d M Y H:i')}*.",
            'Segera kembalikan alat atau ajukan perpanjangan.',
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
            'title' => 'Pengingat H-0',
            'message' => "{$this->borrow->tool?->tool_name} jatuh tempo {$this->borrow->return_due_at->diffForHumans()}. Segera kembalikan.",
            'type' => 'borrow',
            'level' => 'warning',
            'url' => route('electrical.borrows.mine'),
        ];
    }
}
