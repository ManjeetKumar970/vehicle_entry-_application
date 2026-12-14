<?php

namespace App\Policies;

use App\Models\Rate;
use App\Models\User;

class RatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('rates.view');
    }

    public function update(User $user, ?Rate $rate = null): bool
    {
        return $user->can('rates.edit');
    }
}
