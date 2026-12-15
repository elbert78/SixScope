<?php

namespace App\Enums;

/** Expected until the user edits the entry (PF-5). */
enum DividendStatus: string
{
    case Expected = 'expected';
    case Edited = 'edited';
}
