<?php

namespace App\Models;

use App\Enums\ClaimStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property ClaimStatus|null $from_status
 * @property ClaimStatus|null $to_status
 */
#[Fillable(['from_status', 'to_status', 'note'])]
class ClaimEvent extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['from_status' => ClaimStatus::class, 'to_status' => ClaimStatus::class];
    }
}
