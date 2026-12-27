<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class FollowUpDueNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $kind,
        private readonly int $entityId,
        private readonly string $title,
        private readonly string $dueAt,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->kind === 'task' ? 'task_due' : 'follow_up_due',
            'title' => ucfirst($this->kind).' Reminder Due',
            'message' => "{$this->title} is due at {$this->dueAt}.",
            'entity_type' => $this->kind,
            'entity_id' => $this->entityId,
            'due_at' => $this->dueAt,
        ];
    }
}
