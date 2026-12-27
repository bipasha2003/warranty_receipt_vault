<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'receipt_id',
    'user_id',
    'starts_at',
    'expires_at',
    'status',
    'reminder_sent_30d',
    'reminder_sent_7d',
    'reminder_sent_1d',
])]
class Warranty extends Model
{
    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'expires_at' => 'date',
            'reminder_sent_30d' => 'boolean',
            'reminder_sent_7d' => 'boolean',
            'reminder_sent_1d' => 'boolean',
        ];
    }

    // ── Relationships ─────────────────────────────────────────

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Scopes ────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('expires_at', '>=', today());
    }

    public function scopeExpired($query)
    {
        return $query->where('expires_at', '<', today());
    }

    public function scopeExpiringSoon($query, int $days = 30)
    {
        return $query->where('expires_at', '>=', today())
            ->where('expires_at', '<', today()->addDays($days + 1));
    }

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    // ── Helpers ───────────────────────────────────────────────

    public function isActive(): bool
    {
        return ! $this->isExpired();
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isBefore(today());
    }

    public function daysRemaining(): int
    {
        return max(0, (int) today()->diffInDays($this->expires_at));
    }

    /**
     * The warranty is still valid on its expiry date and expires the day after.
     */
    public static function statusFor(CarbonInterface $expiresAt): string
    {
        return match (true) {
            $expiresAt->isBefore(today()) => 'expired',
            today()->diffInDays($expiresAt) <= 30 => 'expiring_soon',
            default => 'active',
        };
    }

    public function resetReminders(): void
    {
        $this->fill([
            'reminder_sent_30d' => false,
            'reminder_sent_7d' => false,
            'reminder_sent_1d' => false,
        ]);
    }
}
