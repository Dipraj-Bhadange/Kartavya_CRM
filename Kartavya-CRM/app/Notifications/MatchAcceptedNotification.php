<?php

namespace App\Notifications;

use App\Models\MatchProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MatchAcceptedNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly MatchProposal $proposal) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'match_accepted',
            'title' => 'Match Proposal Accepted',
            'message' => "Match proposal (#{$this->proposal->id}) has been accepted!",
            'proposal_id' => $this->proposal->id,
            'match_id' => $this->proposal->match_id,
        ];
    }
}
