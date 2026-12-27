<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('tasks.view');
    }

    public function view(User $user, Task $task): bool
    {
        return (int) $user->bureau_id === (int) $task->bureau_id
            && $user->hasPermissionTo('tasks.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('tasks.manage');
    }

    public function update(User $user, Task $task): bool
    {
        return (int) $user->bureau_id === (int) $task->bureau_id
            && ($user->isBureauManager() || $task->assigned_to === $user->id || $task->created_by === $user->id || $user->hasPermissionTo('tasks.manage'));
    }

    public function delete(User $user, Task $task): bool
    {
        return (int) $user->bureau_id === (int) $task->bureau_id
            && ($user->isBureauManager() || $task->created_by === $user->id);
    }
}
