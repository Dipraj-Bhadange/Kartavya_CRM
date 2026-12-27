<?php

namespace App\Enums;

enum MatchStatus: string
{
    case Suggested = 'suggested';
    case Shortlisted = 'shortlisted';
    case Proposed = 'proposed';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case OnHold = 'on_hold';
    case MeetingScheduled = 'meeting_scheduled';
    case Finalized = 'finalized';
}
