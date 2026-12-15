<?php

namespace App\Listeners;

use App\Events\NewsItemTagged;
use App\Services\Alerts\AlertEvaluator;

/**
 * ALT-2, ALT-4: notifies users with an armed News alert on a stock the new item was tagged with.
 * Registered by Laravel's listener discovery from the handle() type hint.
 */
class NotifyNewsAlerts
{
    public function __construct(private readonly AlertEvaluator $evaluator) {}

    public function handle(NewsItemTagged $event): void
    {
        $this->evaluator->evaluateNewsItem($event->newsItem, $event->stockIds);
    }
}
