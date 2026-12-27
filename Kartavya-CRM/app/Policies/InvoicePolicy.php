<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        return (int) $user->bureau_id === (int) $invoice->bureau_id
            && $user->hasPermissionTo('invoices.view');
    }

    public function manage(User $user, Invoice $invoice): bool
    {
        return (int) $user->bureau_id === (int) $invoice->bureau_id
            && $user->hasPermissionTo('invoices.manage');
    }
}
