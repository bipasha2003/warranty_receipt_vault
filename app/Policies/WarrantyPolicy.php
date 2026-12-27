<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warranty;

class WarrantyPolicy
{
    public function view(User $user, Warranty $warranty): bool
    {
        return $user->id === $warranty->user_id;
    }

    public function claim(User $user, Warranty $warranty): bool
    {
        return $user->id === $warranty->user_id;
    }
}
