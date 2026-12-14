<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('expenses.view');
    }

    public function view(User $user, Expense $expense): bool
    {
        return $user->can('expenses.view');
    }

    public function create(User $user): bool
    {
        return $user->can('expenses.add');
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->can('expenses.edit');
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->can('expenses.delete');
    }
}
