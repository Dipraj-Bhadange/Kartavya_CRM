<?php

namespace App\Console\Commands;

use App\Models\FollowUp;
use App\Models\Task;
use App\Models\User;
use App\Notifications\FollowUpDueNotification;
use Illuminate\Console\Command;

class SendDueRemindersCommand extends Command
{
    protected $signature = 'kartavya:send-due-reminders';

    protected $description = 'Dispatch queued in-app notifications for due tasks and follow-ups.';

    public function handle(): int
    {
        $now = now();
        $count = 0;

        $tasks = Task::query()->withoutGlobalScope('bureau')
            ->whereIn('status', ['pending', 'in_progress'])
            ->whereNotNull('reminder_at')
            ->where('reminder_at', '<=', $now)
            ->whereNull('reminded_at')
            ->limit(200)
            ->get();

        foreach ($tasks as $task) {
            if ($task->assigned_to && $user = User::query()->find($task->assigned_to)) {
                $user->notify(new FollowUpDueNotification('task', $task->id, $task->title, $task->due_at?->toIso8601String() ?? $now->toIso8601String()));
            }
            $task->update(['reminded_at' => $now]);
            $count++;
        }

        $followUps = FollowUp::query()->withoutGlobalScope('bureau')
            ->where('status', 'pending')
            ->whereNotNull('reminder_at')
            ->where('reminder_at', '<=', $now)
            ->whereNull('reminded_at')
            ->limit(200)
            ->get();

        foreach ($followUps as $followUp) {
            if ($followUp->assigned_to && $user = User::query()->find($followUp->assigned_to)) {
                $user->notify(new FollowUpDueNotification('follow_up', $followUp->id, $followUp->subject, $followUp->scheduled_at->toIso8601String()));
            }
            $followUp->update(['reminded_at' => $now]);
            $count++;
        }

        $this->info("Processed {$count} due reminder(s).");

        return self::SUCCESS;
    }
}
