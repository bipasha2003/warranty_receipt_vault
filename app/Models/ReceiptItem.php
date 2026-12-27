<?php

namespace App\Models;

use App\Enums\ItemCategory;
use Database\Factories\ReceiptItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property ItemCategory $category
 */
#[Fillable(['name', 'category', 'price', 'warranty_months', 'confidence'])]
class ReceiptItem extends Model
{
    /** @use HasFactory<ReceiptItemFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => ItemCategory::class,
            'price' => 'decimal:2',
            'warranty_months' => 'integer',
            'confidence' => 'float',
        ];
    }

    /** @return BelongsTo<Receipt, $this> */
    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    /** @return HasOne<Warranty, $this> */
    public function warranty(): HasOne
    {
        return $this->hasOne(Warranty::class);
    }
}
