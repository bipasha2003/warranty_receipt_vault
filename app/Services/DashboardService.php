<?php

namespace App\Services;

use App\Enums\ClaimStatus;
use App\Models\ReceiptItem;
use App\Models\User;

class DashboardService
{
    /**
     * @return array{receipts: int, needs_review: int, protected_value: float, active_warranties: int, expiring_soon: int, open_claims: int}
     */
    public function stats(User $user): array
    {
        return [
            'receipts' => $user->receipts()->count(),
            'needs_review' => $user->receipts()->whereIn('status', ['pending_review', 'failed'])->count(),
            'protected_value' => (float) ReceiptItem::whereHas('warranty', fn ($query) => $query->active()->where('user_id', $user->id))->sum('price'),
            'active_warranties' => $user->warranties()->active()->count(),
            'expiring_soon' => $user->warranties()->expiringSoon()->count(),
            'open_claims' => $user->claims()->whereNotIn('status', [ClaimStatus::Resolved, ClaimStatus::Rejected])->count(),
        ];
    }
}
