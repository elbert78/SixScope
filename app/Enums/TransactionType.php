<?php

namespace App\Enums;

/** A Transaction is a buy or a sell (PF-2). */
enum TransactionType: string
{
    case Buy = 'buy';
    case Sell = 'sell';
}
