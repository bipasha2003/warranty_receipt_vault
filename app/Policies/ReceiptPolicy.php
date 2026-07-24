<?php

namespace App\Policies;

use App\Models\Receipt;
use App\Models\User;

class ReceiptPolicy
{
    /**
     * Determine whether the user can view any receipts.
     * (Users can always list their own; the scope handles filtering.)
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the receipt.
     */
    public function view(User $user, Receipt $receipt): bool
    {
        return $user->id === $receipt->user_id;
    }

    /**
     * Determine whether the user can create receipts.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the receipt.
     */
    public function update(User $user, Receipt $receipt): bool
    {
        return $user->id === $receipt->user_id;
    }

    /**
     * Determine whether the user can delete the receipt.
     */
    public function delete(User $user, Receipt $receipt): bool
    {
        return $user->id === $receipt->user_id;
    }
}
