<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->can('users.view');
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->can('users.view') && $this->sameScope($actor, $target);
    }

    public function create(User $actor): bool
    {
        return $actor->can('users.add');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->can('users.edit') && $this->sameScope($actor, $target);
    }

    public function toggleActive(User $actor, User $target): bool
    {
        if ($target->isAdmin() || $actor->is($target) || ! $this->sameScope($actor, $target)) {
            return false;
        }

        return $actor->can('users.edit');
    }

    public function resetPassword(User $actor, User $target): bool
    {
        return $actor->can('users.edit') && $this->sameScope($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        if ($target->isAdmin() || $actor->is($target) || ! $this->sameScope($actor, $target)) {
            return false;
        }

        return $actor->can('users.delete');
    }

    private function sameScope(User $actor, User $target): bool
    {
        if ($actor->isSuperAdmin()) {
            return true;
        }

        return $actor->company_id !== null && $actor->company_id === $target->company_id;
    }
}
