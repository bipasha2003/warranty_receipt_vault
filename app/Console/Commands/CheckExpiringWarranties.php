<?php

namespace App\Console\Commands;

use App\Models\Warranty;
use App\Notifications\WarrantyExpiringNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CheckExpiringWarranties extends Command
{
    protected $signature = 'warranties:check-expiring';

    protected $description = 'Check for expiring warranties and send reminder notifications';

    public function handle(): int
    {
        $this->info('Checking for expiring warranties...');
        $sent = 0;

        // Update status for warranties that have expired since last check
        $expired = Warranty::where('expires_at', '<', now())
            ->where('status', '!=', 'expired')
            ->update(['status' => 'expired']);

        if ($expired > 0) {
            $this->info("Marked {$expired} warranties as expired.");
        }

        // Update status for warranties entering the 30-day window
        Warranty::where('expires_at', '>=', now())
            ->where('expires_at', '<=', now()->addDays(30))
            ->where('status', 'active')
            ->update(['status' => 'expiring_soon']);

        // Send 30-day reminders
        $sent += $this->sendReminders(
            days: 30,
            flag: 'reminder_sent_30d',
        );

        // Send 7-day reminders
        $sent += $this->sendReminders(
            days: 7,
            flag: 'reminder_sent_7d',
        );

        // Send 1-day reminders
        $sent += $this->sendReminders(
            days: 1,
            flag: 'reminder_sent_1d',
        );

        $this->info("Sent {$sent} reminder notifications.");
        Log::info("Warranty check complete: {$sent} reminders sent, {$expired} expired.");

        return self::SUCCESS;
    }

    /**
     * Send reminder notifications for warranties expiring within the given days.
     */
    private function sendReminders(int $days, string $flag): int
    {
        $sent = 0;

        $warranties = Warranty::with(['receipt', 'user'])
            ->where('expires_at', '>=', now())
            ->where('expires_at', '<=', now()->addDays($days))
            ->where($flag, false)
            ->get();

        foreach ($warranties as $warranty) {
            $daysRemaining = max(0, (int) now()->diffInDays($warranty->expires_at, false));

            $warranty->user->notify(
                new WarrantyExpiringNotification($warranty, $daysRemaining)
            );

            $warranty->update([$flag => true]);
            $sent++;
        }

        return $sent;
    }
}
