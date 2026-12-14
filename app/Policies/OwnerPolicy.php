<?php

namespace App\Policies;

use App\Models\Owner;
use App\Models\User;

class OwnerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('vehicles.view') || $user->can('reports.view') || $user->can('ledger.view');
    }

    public function view(User $user, Owner $owner): bool
    {
        return $user->can('vehicles.view') || $user->can('reports.view') || $user->can('ledger.view');
    }

    public function create(User $user): bool
    {
        return $user->can('vehicles.add') || $user->can('dos.add');
    }

    public function update(User $user, Owner $owner): bool
    {
        return $user->can('vehicles.edit');
    }

    public function delete(User $user, Owner $owner): bool
    {
        return $user->can('vehicles.delete');
    }
}
