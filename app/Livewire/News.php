<?php

namespace App\Livewire;

use App\Services\News\NewsQuery;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The News page (NEWS-6): headlines from the RSS feeds, filterable by source, ticker, Watchlist stocks and Listing Events.
 */
class News extends Component
{
    use WithPagination;

    public const PER_PAGE = 25;

    #[Url(except: '')]
    public string $source = '';

    #[Url(except: '')]
    public string $ticker = '';

    #[Url(except: false)]
    public bool $watchlistOnly = false;

    #[Url(except: false)]
    public bool $listingOnly = false;

    #[Url(except: '')]
    public string $search = '';

    public function updated(string $property): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('source', 'ticker', 'watchlistOnly', 'listingOnly', 'search');
        $this->resetPage();
    }

    public function render(NewsQuery $news)
    {
        $items = $news->search([
            'source' => $this->source,
            'ticker' => $this->ticker,
            'watchlistOf' => $this->watchlistOnly ? Auth::user() : null,
            'listingEventsOnly' => $this->listingOnly,
            'search' => $this->search,
        ], self::PER_PAGE);

        return view('livewire.news', [
            'items' => $items,
            'sources' => collect((array) config('news.feeds'))->map(fn (array $feed): string => $feed['name'])->all(),
            'hasFilters' => $this->source !== '' || $this->ticker !== '' || $this->watchlistOnly || $this->listingOnly || $this->search !== '',
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.news'),
            'breadcrumbs' => [__('nav.groups.main'), __('nav.items.news')],
        ]);
    }
}
