<?php

namespace App\Enums;

enum CorporateEventType: string
{
    case Dividend = 'dividend';
    case Split = 'split';
    case Earnings = 'earnings';
}
