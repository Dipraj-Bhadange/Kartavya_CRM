<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function view(User $user, Payment $payment): bool
    {
        return (int) $user->bureau_id === (int) $payment->bureau_id
            && $user->hasPermissionTo('payments.view');
    }

    public function refund(User $user, Payment $payment): bool
    {
        return (int) $user->bureau_id === (int) $payment->bureau_id
            && $user->hasPermissionTo('payments.refund');
    }
}
