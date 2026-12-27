<?php

namespace App\Policies;

use App\Models\Membership;
use App\Models\User;

class MembershipPolicy
{
    public function view(User $user, Membership $membership): bool
    {
        return (int) $user->bureau_id === (int) $membership->bureau_id
            && $user->hasPermissionTo('memberships.view');
    }

    public function manage(User $user, Membership $membership): bool
    {
        return (int) $user->bureau_id === (int) $membership->bureau_id
            && $user->hasPermissionTo('memberships.manage');
    }
}
