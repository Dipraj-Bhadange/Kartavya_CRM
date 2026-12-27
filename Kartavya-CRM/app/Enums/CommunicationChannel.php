<?php

namespace App\Enums;

enum CommunicationChannel: string
{
    case WhatsApp = 'whatsapp';
    case Sms = 'sms';
    case Email = 'email';
    case InApp = 'in_app';
}
