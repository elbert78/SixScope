<?php

namespace App\Services\News;

use App\Models\NewsItem;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Read side of News for the Overview card, the Stock page, the News page and the Calendar (NEWS-4, NEWS-6).
 * Every list is newest first and eager-loads the tagged stocks.
 */
class NewsQuery
{
    /**
     * The newest items, for the Overview card. With a user, items tagged with a Watchlist stock that were
     * published within config('news.watchlist_priority_days') come first (each group newest first).
     *
     * @return Collection<int, NewsItem>
     */
    public function latest(int $limit, ?User $prioritizeWatchlistOf = null): Collection
    {
        $query = $this->base();

        if ($prioritizeWatchlistOf !== null) {
            $cutoff = now()->subDays((int) config('news.watchlist_priority_days', 7));

            $query->orderByRaw(
                '(news_items.published_at >= ? AND '.$this->watchlistExistsSql().') DESC',
                [$cutoff, $prioritizeWatchlistOf->id],
            );
        }

        return $this->newestFirst($query)->limit($limit)->get();
    }

    /**
     * Items tagged with the stock, for the Stock page News tab.
     *
     * @return LengthAwarePaginator<int, NewsItem>
     */
    public function forStock(Stock $stock, int $perPage): LengthAwarePaginator
    {
        return $this->newestFirst($this->base())
            ->whereHas('stocks', fn (Builder $q) => $q->whereKey($stock->getKey()))
            ->paginate($perPage);
    }

    /**
     * Filtered list for the News page.
     *
     * @param  array{source?: string|null, ticker?: string|null, watchlistOf?: User|null, listingEventsOnly?: bool|null, search?: string|null}  $filters
     * @return LengthAwarePaginator<int, NewsItem>
     */
    public function search(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->base();

        if (filled($filters['source'] ?? null)) {
            $query->where('source', $filters['source']);
        }

        if (filled($filters['ticker'] ?? null)) {
            $ticker = strtoupper(trim((string) $filters['ticker']));
            $query->whereHas('stocks', fn (Builder $q) => $q->where('ticker', $ticker));
        }

        if (($filters['watchlistOf'] ?? null) instanceof User) {
            $userId = $filters['watchlistOf']->id;
            $query->whereRaw($this->watchlistExistsSql(), [$userId]);
        }

        if (! empty($filters['listingEventsOnly'])) {
            $query->where('is_listing_event', true);
        }

        if (filled($filters['search'] ?? null)) {
            $term = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $filters['search']));
            $query->whereRaw("news_items.headline LIKE ? ESCAPE '\\'", ['%'.$term.'%']);
        }

        return $this->newestFirst($query)->paginate($perPage);
    }

    /**
     * Listing Events from the last $days days, for the Calendar's Listing Updates panel.
     *
     * @return Collection<int, NewsItem>
     */
    public function listingEvents(int $days = 30): Collection
    {
        return $this->newestFirst($this->base())
            ->where('is_listing_event', true)
            ->where('published_at', '>=', now()->subDays($days))
            ->get();
    }

    /**
     * @return Builder<NewsItem>
     */
    private function base(): Builder
    {
        return NewsItem::query()
            ->with(['stocks' => fn ($q) => $q->orderBy('ticker')]);
    }

    /**
     * @param  Builder<NewsItem>  $query
     * @return Builder<NewsItem>
     */
    private function newestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('news_items.published_at')->orderByDesc('news_items.id');
    }

    /**
     * SQL (one user id binding) true when the item is tagged with a stock on that user's Watchlist.
     */
    private function watchlistExistsSql(): string
    {
        return 'EXISTS (SELECT 1 FROM news_item_stock nis JOIN watchlist_items wi ON wi.stock_id = nis.stock_id'
            .' WHERE nis.news_item_id = news_items.id AND wi.user_id = ?)';
    }
}
