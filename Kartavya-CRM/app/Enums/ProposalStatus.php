<?php

namespace App\Enums;

enum ProposalStatus: string
{
    case Pending = 'pending';
    case Sent = 'sent';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case NeedsDiscussion = 'needs_discussion';
    case Expired = 'expired';
    case Withdrawn = 'withdrawn';
}
