<?php

namespace App\Livewire;

use App\Enums\CalendarScope;
use App\Services\Calendar\CalendarService;
use App\Services\MarketData\TradingCalendar;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The Calendar page (CAL-1..3): upcoming Corporate Events and IDX holidays, the Economic Calendar widget for Indonesia
 * and the Listing Updates panel.
 */
class Calendar extends Component
{
    /** Widget script of the TradingView Economic Calendar (CAL-2). */
    public const TRADINGVIEW_SCRIPT = 'https://s3.tradingview.com/external-embedding/embed-widget-events.js';

    /** Look-ahead choices, in days. */
    public const RANGES = [7, 30, 90];

    public const LISTING_DAYS = 30;

    /** New listings are shown in batches of this size. */
    public const LISTING_BATCH = 20;

    #[Url]
    public string $scope = 'all';

    #[Url]
    public int $days = 30;

    /** How many new listings are shown; grows by LISTING_BATCH. */
    public int $listingLimit = self::LISTING_BATCH;

    public function setScope(string $scope): void
    {
        if (CalendarScope::tryFrom($scope) !== null) {
            $this->scope = $scope;
        }
    }

    public function showMoreListings(): void
    {
        $this->listingLimit += self::LISTING_BATCH;
    }

    public function setDays(int $days): void
    {
        if (in_array($days, self::RANGES, true)) {
            $this->days = $days;
        }
    }

    /**
     * The TradingView Economic Calendar config for Indonesia (CAL-2).
     *
     * @return array{src: string, config: array<string, mixed>}
     */
    protected function widget(): array
    {
        return [
            'src' => self::TRADINGVIEW_SCRIPT,
            'config' => [
                'colorTheme' => 'dark',
                'isTransparent' => true,
                'locale' => app()->getLocale() === 'id' ? 'id' : 'en',
                'countryFilter' => 'id',
                'importanceFilter' => '-1,0,1',
                'width' => '100%',
                'height' => 500,
            ],
        ];
    }

    public function render(CalendarService $calendar, TradingCalendar $trading)
    {
        $scope = CalendarScope::tryFrom($this->scope) ?? CalendarScope::All;
        $days = in_array($this->days, self::RANGES, true) ? $this->days : 30;
        $today = $trading->today();

        return view('livewire.calendar', [
            'entries' => collect($calendar->upcoming($today, $today->addDays($days), $scope, Auth::user()))->groupBy('date'),
            'activeScope' => $scope,
            'activeDays' => $days,
            'scopes' => CalendarScope::cases(),
            'ranges' => self::RANGES,
            'listing' => $calendar->listingUpdates(self::LISTING_DAYS),
            'listingLimit' => max(self::LISTING_BATCH, $this->listingLimit),
            'widget' => $this->widget(),
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.calendar'),
            'breadcrumbs' => [__('nav.groups.info'), __('nav.items.calendar')],
        ]);
    }
}
