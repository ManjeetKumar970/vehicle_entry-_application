<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments.view');
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->can('payments.view');
    }

    public function create(User $user): bool
    {
        return $user->can('payments.add');
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->can('payments.edit');
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->can('payments.delete');
    }
}
