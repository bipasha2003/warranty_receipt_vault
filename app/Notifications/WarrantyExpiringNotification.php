<?php

namespace App\Notifications;

use App\Models\Warranty;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WarrantyExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Warranty $warranty,
        public readonly int $daysRemaining,
    ) {
        $this->onQueue('reminders');
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $receipt = $this->warranty->receipt;
        $itemName = $receipt->item_name ?? 'an item';
        $storeName = $receipt->store_name ?? 'a store';
        $expiresAt = $this->warranty->expires_at->format('F j, Y');

        $subject = match (true) {
            $this->daysRemaining === 0 => "Warranty expires today: {$itemName}",
            $this->daysRemaining === 1 => "Warranty expires tomorrow: {$itemName}",
            $this->daysRemaining <= 7 => "Warranty expiring in {$this->daysRemaining} days: {$itemName}",
            default => "Warranty reminder: {$itemName} expires in {$this->daysRemaining} days",
        };

        return (new MailMessage)
            ->subject($subject)
            ->greeting("Hi {$notifiable->name},")
            ->line("Your warranty for **{$itemName}** purchased from **{$storeName}** is expiring soon.")
            ->line("**Expiry date:** {$expiresAt} ({$this->daysRemaining} days remaining)")
            ->when($receipt->price, function (MailMessage $mail) use ($receipt) {
                return $mail->line("**Purchase price:** \${$receipt->price}");
            })
            ->action('View Receipt', url("/receipts/{$receipt->id}"))
            ->line('If your product needs warranty service, make sure to act before the expiry date.')
            ->salutation('— Receipt Vault');
    }
}
