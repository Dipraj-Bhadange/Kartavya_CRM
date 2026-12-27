<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('attendance.view') || $user->hasPermissionTo('attendance.checkin');
    }

    public function view(User $user, Attendance $attendance): bool
    {
        if ((int) $user->bureau_id !== (int) $attendance->bureau_id) {
            return false;
        }

        return $attendance->user_id === $user->id || $user->hasPermissionTo('attendance.view');
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return (int) $user->bureau_id === (int) $attendance->bureau_id
            && $user->hasPermissionTo('attendance.manage');
    }
}
