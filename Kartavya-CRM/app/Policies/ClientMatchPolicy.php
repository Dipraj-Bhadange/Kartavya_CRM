<?php

namespace App\Policies;

use App\Models\ClientMatch;
use App\Models\User;

class ClientMatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('matches.view');
    }

    public function view(User $user, ClientMatch $match): bool
    {
        return (int) $user->bureau_id === (int) $match->bureau_id
            && $user->hasPermissionTo('matches.view');
    }

    public function update(User $user, ClientMatch $match): bool
    {
        return (int) $user->bureau_id === (int) $match->bureau_id
            && $user->hasPermissionTo('matches.manage');
    }

    public function delete(User $user, ClientMatch $match): bool
    {
        return (int) $user->bureau_id === (int) $match->bureau_id
            && $user->hasPermissionTo('matches.manage');
    }
}
