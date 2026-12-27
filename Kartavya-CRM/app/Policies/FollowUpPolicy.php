<?php

namespace App\Policies;

use App\Models\FollowUp;
use App\Models\User;

class FollowUpPolicy
{
    public function view(User $user, FollowUp $followUp): bool
    {
        return (int) $user->bureau_id === (int) $followUp->bureau_id
            && $user->hasPermissionTo('followups.view');
    }

    public function update(User $user, FollowUp $followUp): bool
    {
        return (int) $user->bureau_id === (int) $followUp->bureau_id
            && ($user->isBureauManager() || $followUp->assigned_to === $user->id || $user->hasPermissionTo('followups.manage'));
    }

    public function delete(User $user, FollowUp $followUp): bool
    {
        return (int) $user->bureau_id === (int) $followUp->bureau_id
            && ($user->isBureauManager() || $followUp->created_by === $user->id);
    }
}
