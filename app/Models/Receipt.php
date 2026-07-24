<?php

namespace App\Models;

use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'user_id',
    'image_path',
    'thumbnail_path',
    'store_name',
    'item_name',
    'price',
    'purchase_date',
    'warranty_months',
    'raw_ai_response',
    'status',
])]
class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'purchase_date' => 'date',
            'warranty_months' => 'integer',
            'raw_ai_response' => 'array',
        ];
    }

    // ── Relationships ─────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function warranty(): HasOne
    {
        return $this->hasOne(\App\Models\Warranty::class);
    }

    // ── Scopes ────────────────────────────────────────────────

    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopePendingReview($query)
    {
        return $query->where('status', 'pending_review');
    }

    // ── Helpers ───────────────────────────────────────────────

    public function isPendingParse(): bool
    {
        return $this->status === 'pending_parse';
    }

    public function isPendingReview(): bool
    {
        return $this->status === 'pending_review';
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }
}
