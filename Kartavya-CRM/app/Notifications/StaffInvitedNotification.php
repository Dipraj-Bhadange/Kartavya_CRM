<?php

namespace App\Notifications;

use App\Models\Bureau;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StaffInvitedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Bureau $bureau,
        private readonly string $roleLabel,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'staff_invited',
            'title' => 'Welcome to '.$this->bureau->name,
            'message' => "You have been added to {$this->bureau->name} as {$this->roleLabel}.",
            'bureau_id' => $this->bureau->id,
        ];
    }
}
