<?php

namespace App\Enums;

enum MaritalStatus: string
{
    case NeverMarried = 'never_married';
    case Divorced = 'divorced';
    case Widowed = 'widowed';
    case AwaitingDivorce = 'awaiting_divorce';
    case Annulled = 'annulled';
}
