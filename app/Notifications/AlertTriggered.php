<?php

namespace App\Notifications;

use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\NewsItem;
use Illuminate\Notifications\Notification;

/**
 * The in-app Notification of a triggered Alert (ALT-3, ALT-6): database channel only. The payload holds data, not
 * text, so the UI renders it in the viewer's language.
 *
 * Payload keys: alert_id, type (AlertType value), stock_id, ticker, stock_name, threshold (float|null),
 * observed (float|null: the last price, the Price Change %, the volume multiple or the days to the ex-date),
 * news_item_id, headline, url (News alerts only, otherwise null), triggered_at (ISO 8601).
 */
class AlertTriggered extends Notification
{
    public function __construct(
        public readonly Alert $alert,
        public readonly ?float $observed = null,
        public readonly ?NewsItem $newsItem = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{alert_id: int, type: string, stock_id: int, ticker: string, stock_name: string, threshold: float|null, observed: float|null, news_item_id: int|null, headline: string|null, url: string|null, triggered_at: string}
     */
    public function toArray(object $notifiable): array
    {
        $stock = $this->alert->stock;

        return [
            'alert_id' => $this->alert->id,
            'type' => $this->alert->type->value,
            'stock_id' => $stock->id,
            'ticker' => $stock->ticker,
            'stock_name' => $stock->name,
            'threshold' => $this->alert->type === AlertType::News || $this->alert->threshold === null ? null : (float) $this->alert->threshold,
            'observed' => $this->observed,
            'news_item_id' => $this->newsItem?->id,
            'headline' => $this->newsItem?->headline,
            'url' => $this->newsItem?->url,
            'triggered_at' => now()->toIso8601String(),
        ];
    }
}
