<?php

namespace App\Models;

use Database\Factories\NewsItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * One headline from an RSS feed (NEWS-2). Never holds article text.
 *
 * @property string $source feed key from config('news.feeds')
 * @property string $headline
 * @property string|null $snippet
 * @property string $url
 * @property bool $is_listing_event
 */
class NewsItem extends Model
{
    /** @use HasFactory<NewsItemFactory> */
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_listing_event' => 'boolean',
        ];
    }

    /**
     * The Stocks this item is tagged with; the pivot's matched_on is "ticker" or "name".
     */
    public function stocks(): BelongsToMany
    {
        return $this->belongsToMany(Stock::class, 'news_item_stock')->withPivot('matched_on');
    }

    /**
     * Display name of the feed this item came from, falling back to the stored key.
     */
    public function sourceName(): string
    {
        return (string) config("news.feeds.{$this->source}.name", $this->source);
    }
}
