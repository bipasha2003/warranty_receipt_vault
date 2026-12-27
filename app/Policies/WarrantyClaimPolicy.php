<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WarrantyClaim;

class WarrantyClaimPolicy
{
    public function view(User $user, WarrantyClaim $claim): bool
    {
        return $user->id === $claim->user_id;
    }

    public function update(User $user, WarrantyClaim $claim): bool
    {
        return $user->id === $claim->user_id;
    }

    public function delete(User $user, WarrantyClaim $claim): bool
    {
        return $user->id === $claim->user_id;
    }
}
