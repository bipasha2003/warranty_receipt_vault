<?php

namespace App\Models;

use App\Enums\WarrantyState;
use Database\Factories\WarrantyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A warranty is valid through its expiry date and expires the day after.
 *
 * @property Carbon $starts_at
 * @property Carbon $expires_at
 * @property-read WarrantyState $state
 */
#[Fillable([
    'receipt_id', 'receipt_item_id', 'user_id', 'starts_at', 'expires_at',
    'reminder_sent_30d', 'reminder_sent_7d', 'reminder_sent_1d',
])]
class Warranty extends Model
{
    /** @use HasFactory<WarrantyFactory> */
    use HasFactory;

    public const int EXPIRING_SOON_DAYS = 30;

    /** @return array<string, string> */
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

    /** @return BelongsTo<Receipt, $this> */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    /** @return BelongsTo<ReceiptItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(ReceiptItem::class, 'receipt_item_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<WarrantyClaim, $this> */
    public function claims(): HasMany
    {
        return $this->hasMany(WarrantyClaim::class)->latest('id');
    }

    /** @param Builder<$this> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('expires_at', '>=', today());
    }

    /** @param Builder<$this> $query */
    public function scopeExpired(Builder $query): void
    {
        $query->where('expires_at', '<', today());
    }

    /** @param Builder<$this> $query */
    public function scopeExpiringSoon(Builder $query): void
    {
        $query->where('expires_at', '>=', today())
            ->where('expires_at', '<', today()->addDays(self::EXPIRING_SOON_DAYS + 1));
    }

    /** @return Attribute<covariant WarrantyState, never> */
    protected function state(): Attribute
    {
        return Attribute::get(fn (): WarrantyState => match (true) {
            $this->expires_at->isBefore(today()) => WarrantyState::Expired,
            $this->daysRemaining() <= self::EXPIRING_SOON_DAYS => WarrantyState::ExpiringSoon,
            default => WarrantyState::Active,
        });
    }

    public function daysRemaining(): int
    {
        return max(0, (int) today()->diffInDays($this->expires_at));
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
