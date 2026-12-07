<?php

namespace App\Enums;

enum InviteEventType: string
{
    case Opened = 'opened';
    case Registered = 'registered';
    case Joined = 'joined';
    case FirstItem = 'first_item';
}
