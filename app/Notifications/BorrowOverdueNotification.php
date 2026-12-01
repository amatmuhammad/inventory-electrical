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

class BorrowOverdueNotification extends Notification implements ShouldQueue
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
            ->subject('Peminjaman Alat Terlambat - E-Inventory')
            ->greeting("Halo {$notifiable->name},")
            ->line("Peminjaman {$this->borrow->tool?->tool_name} telah melewati batas waktu {$this->borrow->return_due_at->translatedFormat('d F Y H:i')}.")
            ->line('Alat wajib segera dikembalikan. Kepala Divisi telah menerima notifikasi eskalasi.')
            ->action('Kembalikan Sekarang', route('electrical.borrows.mine'))
            ->salutation('Tim E-Inventory');
    }

    public function toWhatsApp(object $notifiable): WhatsAppMessage
    {
        $borrow = $this->borrow;

        return WhatsAppMessage::create(implode("\n", [
            '🚨 *Peminjaman Terlambat - E-Inventory*',
            '',
            "Halo {$notifiable->name},",
            "Peminjaman *{$borrow->tool?->tool_name}* telah melewati batas waktu *{$borrow->return_due_at->translatedFormat('d M Y H:i')}*.",
            'Alat wajib segera dikembalikan. Kepala Divisi telah menerima notifikasi eskalasi.',
            '',
            'Kembalikan sekarang: '.route('electrical.borrows.mine'),
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'Peminjaman Terlambat',
            'message' => "{$this->borrow->tool?->tool_name} terlambat dikembalikan. Segera kembalikan alat.",
            'type' => 'borrow',
            'level' => 'danger',
            'url' => route('electrical.borrows.mine'),
        ];
    }
}
