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

class BorrowOverdueEscalationNotification extends Notification implements ShouldQueue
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
        $borrower = $this->borrow->borrower;

        return (new MailMessage)
            ->subject('Eskalasi Keterlambatan Peminjaman - E-Inventory')
            ->greeting("Halo {$notifiable->name},")
            ->line("{$borrower?->name} ({$borrower?->primaryRoleLabel()}) terlambat mengembalikan {$this->borrow->quantity} unit {$this->borrow->tool?->tool_name}.")
            ->line("Lokasi/keperluan: {$this->borrow->purpose_location}")
            ->line("Batas kembali: {$this->borrow->return_due_at->translatedFormat('d F Y H:i')}.")
            ->line("Kontak peminjam: {$borrower?->phone_number}")
            ->action('Lihat Direktori Peminjam', route('electrical.borrows.index'))
            ->salutation('Tim E-Inventory');
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        $borrow = $this->borrow;
        $borrower = $borrow->borrower;

        return WhatsAppMessage::create(implode("\n", [
            '🚨 *Eskalasi Keterlambatan - E-Inventory*',
            '',
            "Halo {$notifiable->name},",
            "{$borrower?->name} ({$borrower?->primaryRoleLabel()}) terlambat mengembalikan *{$borrow->quantity} unit {$borrow->tool?->tool_name}*.",
            "Lokasi/keperluan: {$borrow->purpose_location}",
            "Batas kembali: *{$borrow->return_due_at->translatedFormat('d M Y H:i')}*.",
            "Kontak peminjam: {$borrower?->phone_number}",
            '',
            'Direktori peminjam: '.route('electrical.borrows.index'),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Eskalasi Keterlambatan',
            'message' => "{$this->borrow->borrower?->name} terlambat mengembalikan {$this->borrow->tool?->tool_name}.",
            'type' => 'borrow',
            'level' => 'danger',
            'url' => route('electrical.borrows.index'),
        ];
    }
}
