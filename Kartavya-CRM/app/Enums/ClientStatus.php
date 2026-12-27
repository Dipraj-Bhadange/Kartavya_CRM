<?php

namespace App\Enums;

enum ClientStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case OnHold = 'on_hold';
    case Matched = 'matched';
    case Married = 'married';
    case Archived = 'archived';
}
