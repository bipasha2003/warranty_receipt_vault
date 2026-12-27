<?php

namespace App\Models;

use App\Enums\ReceiptStatus;
use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property ReceiptStatus $status
 * @property Carbon|null $purchase_date
 * @property array<string, float|null>|null $confidence
 * @property-read string $title
 */
#[Fillable([
    'user_id', 'image_path', 'thumbnail_path', 'store_name', 'price',
    'purchase_date', 'raw_ai_response', 'confidence', 'status',
])]
class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'purchase_date' => 'date',
            'raw_ai_response' => 'array',
            'confidence' => 'array',
            'status' => ReceiptStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<ReceiptItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(ReceiptItem::class)->orderBy('id');
    }

    /** @return HasMany<Warranty, $this> */
    public function warranties(): HasMany
    {
        return $this->hasMany(Warranty::class);
    }

    /** @param Builder<$this> $query */
    public function scopeConfirmed(Builder $query): void
    {
        $query->where('status', ReceiptStatus::Confirmed);
    }

    /** @return Attribute<string, never> */
    protected function title(): Attribute
    {
        return Attribute::get(function (): string {
            $extra = $this->items->count() - 1;

            return match (true) {
                $extra > 0 => "{$this->items->first()->name} + {$extra} more",
                $extra === 0 => $this->items->first()->name,
                default => $this->store_name ?? 'Untitled receipt',
            };
        });
    }

    public function isPendingParse(): bool
    {
        return $this->status === ReceiptStatus::PendingParse;
    }

    public function isConfirmed(): bool
    {
        return $this->status === ReceiptStatus::Confirmed;
    }

    public function isPdf(): bool
    {
        return str_ends_with($this->image_path, '.pdf');
    }

    /** Did the AI flag this field as uncertain? */
    public function isUncertain(string $field): bool
    {
        $confidence = $this->confidence[$field] ?? null;

        return ! $this->isConfirmed() && $confidence !== null && $confidence < config('ai.confidence_threshold');
    }
}
