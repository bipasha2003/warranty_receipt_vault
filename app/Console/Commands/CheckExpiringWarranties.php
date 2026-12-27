<?php

namespace App\Console\Commands;

use App\Models\Warranty;
use App\Notifications\WarrantyExpiringNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckExpiringWarranties extends Command
{
    /**
     * Days before expiry => column recording that the reminder went out.
     * Ordered from the most to the least urgent.
     */
    private const array REMINDERS = [
        1 => 'reminder_sent_1d',
        7 => 'reminder_sent_7d',
        30 => 'reminder_sent_30d',
    ];

    protected $signature = 'warranties:check-expiring';

    protected $description = 'Update warranty statuses and send expiry reminders';

    public function handle(): int
    {
        $expired = Warranty::expired()->where('status', '!=', 'expired')->update(['status' => 'expired']);
        Warranty::expiringSoon()->where('status', 'active')->update(['status' => 'expiring_soon']);

        $sent = 0;

        Warranty::expiringSoon()
            ->with(['receipt', 'user'])
            ->chunkById(200, function ($warranties) use (&$sent): void {
                foreach ($warranties as $warranty) {
                    $sent += (int) $this->remind($warranty);
                }
            });

        $this->info("Sent {$sent} reminders, marked {$expired} warranties as expired.");
        Log::info('Warranty check complete.', ['sent' => $sent, 'expired' => $expired]);

        return self::SUCCESS;
    }

    /**
     * Send at most one reminder: the most urgent one that is due. Wider windows
     * are marked as sent too, so a warranty added late doesn't get three emails.
     */
    private function remind(Warranty $warranty): bool
    {
        $daysRemaining = $warranty->daysRemaining();
        $due = array_filter(self::REMINDERS, fn (int $days) => $daysRemaining <= $days, ARRAY_FILTER_USE_KEY);
        $mostUrgent = reset($due);

        if ($mostUrgent === false || $warranty->{$mostUrgent}) {
            return false;
        }

        $warranty->update(array_fill_keys($due, true));
        $warranty->user->notify(new WarrantyExpiringNotification($warranty, $daysRemaining));

        return true;
    }
}
