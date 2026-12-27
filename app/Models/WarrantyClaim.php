<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use Database\Factories\WarrantyClaimFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property ClaimStatus $status
 */
#[Fillable(['user_id', 'title', 'description', 'reference_number', 'status', 'closed_at'])]
class WarrantyClaim extends Model
{
    /** @use HasFactory<WarrantyClaimFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => ClaimStatus::class, 'closed_at' => 'datetime'];
    }

    /** @return BelongsTo<Warranty, $this> */
    public function warranty(): BelongsTo
    {
        return $this->belongsTo(Warranty::class);
    }

    /** @return HasMany<ClaimEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ClaimEvent::class)->latest('id');
    }

    /** @return HasMany<ClaimDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(ClaimDocument::class);
    }
}
