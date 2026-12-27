<?php

namespace App\Notifications;

use App\Models\Warranty;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WarrantyExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly Warranty $warranty,
        public readonly int $daysRemaining,
    ) {
        $this->onQueue('reminders');
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $item = $this->warranty->item;

        return (new MailMessage)
            ->subject($this->headline())
            ->greeting("Hi {$notifiable->name},")
            ->line("Your warranty for **{$item->name}** from **{$this->warranty->receipt->store_name}** is about to end.")
            ->line("**Last day:** {$this->warranty->expires_at->format('F j, Y')}")
            ->when($item->price !== null, fn (MailMessage $mail) => $mail->line('**Purchase price:** '.Money::format($item->price)))
            ->action('View warranty', route('warranties.show', $this->warranty))
            ->line('If something is wrong with it, open a claim before the warranty ends.')
            ->salutation('— Receipt Vault');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'warranty_id' => $this->warranty->id,
            'message' => $this->headline(),
        ];
    }

    private function headline(): string
    {
        $when = match ($this->daysRemaining) {
            0 => 'today',
            1 => 'tomorrow',
            default => "in {$this->daysRemaining} days",
        };

        return "Warranty for {$this->warranty->item->name} expires {$when}";
    }
}
