<?php

namespace App\Enums;

/** ALT-5. */
enum AlertStatus: string
{
    case Armed = 'armed';
    case Triggered = 'triggered';
    case Disarmed = 'disarmed';
}
