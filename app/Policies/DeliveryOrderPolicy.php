<?php

namespace App\Policies;

use App\Models\DeliveryOrder;
use App\Models\User;

class DeliveryOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('dos.view');
    }

    public function view(User $user, DeliveryOrder $do): bool
    {
        return $user->can('dos.view');
    }

    public function create(User $user): bool
    {
        return $user->can('dos.add');
    }

    public function update(User $user, DeliveryOrder $do): bool
    {
        return $user->can('dos.edit');
    }

    public function cancel(User $user, DeliveryOrder $do): bool
    {
        return $user->can('do.cancel') || $user->can('dos.delete');
    }
}
