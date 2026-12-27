<?php

namespace App\Notifications;

use App\Models\MatchProposal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MatchProposalNotification extends Notification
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
            'type' => 'match_proposal',
            'title' => 'New Match Proposal',
            'message' => "A new match proposal (#{$this->proposal->id}) has been sent for your assigned client.",
            'proposal_id' => $this->proposal->id,
            'match_id' => $this->proposal->match_id,
        ];
    }
}
