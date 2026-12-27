<?php

namespace App\Notifications;

use App\Models\Client;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ClientAssignedNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Client $client,
        private readonly User $assignedBy,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'client_assigned',
            'title' => 'New Client Assigned',
            'message' => "{$this->client->full_name} ({$this->client->client_code}) was assigned to you by {$this->assignedBy->name}.",
            'client_id' => $this->client->id,
            'client_code' => $this->client->client_code,
        ];
    }
}
