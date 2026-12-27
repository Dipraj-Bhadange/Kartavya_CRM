<?php

namespace App\Notifications;

use App\Models\Membership;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MembershipExpiringNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Membership $membership) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'membership_expiring',
            'title' => 'Client Membership Expiring Soon',
            'message' => "Membership #{$this->membership->id} expires on {$this->membership->expiry_date?->format('Y-m-d')}.",
            'membership_id' => $this->membership->id,
            'client_id' => $this->membership->client_id,
            'expiry_date' => $this->membership->expiry_date?->format('Y-m-d'),
        ];
    }
}
