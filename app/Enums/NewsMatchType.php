<?php

namespace App\Enums;

/**
 * How a News Item was matched to a Stock (news_item_stock.matched_on, NEWS-4).
 */
enum NewsMatchType: string
{
    case Ticker = 'ticker';
    case Name = 'name';
}
