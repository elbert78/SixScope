<?php

namespace App\Services\Calendar;

use App\Enums\CalendarEntryType;
use App\Enums\CalendarScope;
use App\Enums\CorporateEventType;
use App\Models\CorporateEvent;
use App\Models\NewsItem;
use App\Models\Stock;
use App\Models\TradingDay;
use App\Models\User;
use App\Services\News\NewsQuery;
use App\Services\Portfolio\PortfolioCalculator;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;

/**
 * Data for the Calendar page, the Overview "Upcoming" card and the Listing Updates panel (CAL-1, CAL-3).
 */
class CalendarService
{
    public function __construct(
        private readonly PortfolioCalculator $portfolios,
        private readonly NewsQuery $news,
    ) {}

    /**
     * Ex-dividend dates (with amount per share when known), earnings dates and IDX holidays from $from to $to inclusive,
     * sorted by date, then holidays, ex-dividends, earnings, then ticker. Holidays are market-wide and listed in every scope.
     * Watchlist and Portfolio scopes need a user and cover the user's Watchlist stocks or stocks with an open holding in any of
     * their Portfolios; without a user they list no stock events. Only active stocks appear. Splits are not listed.
     *
     * @return list<array{date: string, type: CalendarEntryType, ticker: string|null, name: string|null, amount: float|null, reason: string|null}>
     */
    public function upcoming(CarbonInterface $from, CarbonInterface $to, CalendarScope $scope = CalendarScope::All, ?User $user = null): array
    {
        $entries = [];

        foreach ($this->stockEvents($from, $to, $scope, $user) as $event) {
            $entries[] = [
                'date' => $event->date->toDateString(),
                'type' => $event->type === CorporateEventType::Dividend ? CalendarEntryType::ExDividend : CalendarEntryType::Earnings,
                'ticker' => $event->stock->ticker,
                'name' => $event->stock->name,
                'amount' => $event->type === CorporateEventType::Dividend ? $event->amount : null,
                'reason' => null,
            ];
        }

        $holidays = TradingDay::query()->where('is_trading_day', false)
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())->get()
            ->reject(fn (TradingDay $day): bool => $day->date->isWeekend());

        foreach ($holidays as $day) {
            $entries[] = ['date' => $day->date->toDateString(), 'type' => CalendarEntryType::Holiday, 'ticker' => null, 'name' => null, 'amount' => null, 'reason' => $day->reason];
        }

        $typeOrder = [CalendarEntryType::Holiday->value => 0, CalendarEntryType::ExDividend->value => 1, CalendarEntryType::Earnings->value => 2];

        usort($entries, fn (array $a, array $b): int => [$a['date'], $typeOrder[$a['type']->value], $a['ticker'] ?? '']
            <=> [$b['date'], $typeOrder[$b['type']->value], $b['ticker'] ?? '']);

        return $entries;
    }

    /**
     * CAL-3: stocks added to the Universe in the last $days days (active, newest first) and the latest Listing Event news.
     *
     * @return array{stocks: Collection<int, Stock>, news: \Illuminate\Support\Collection<int, NewsItem>}
     */
    public function listingUpdates(int $days = 30): array
    {
        return [
            'stocks' => Stock::query()->active()->where('created_at', '>=', now()->subDays($days))->orderByDesc('created_at')->orderBy('ticker')->get(),
            'news' => $this->news->listingEvents($days),
        ];
    }

    /**
     * @return Collection<int, CorporateEvent>
     */
    private function stockEvents(CarbonInterface $from, CarbonInterface $to, CalendarScope $scope, ?User $user): Collection
    {
        $query = CorporateEvent::query()->with('stock')
            ->whereIn('type', [CorporateEventType::Dividend->value, CorporateEventType::Earnings->value])
            ->whereDate('date', '>=', $from->toDateString())->whereDate('date', '<=', $to->toDateString())
            ->whereHas('stock', fn ($stocks) => $stocks->active());

        if ($scope === CalendarScope::Watchlist) {
            if ($user === null) {
                return new Collection;
            }

            $query->whereIn('stock_id', $user->watchlistStocks()->select('stocks.id'));
        } elseif ($scope === CalendarScope::Portfolio) {
            if ($user === null) {
                return new Collection;
            }

            $held = $user->portfolios()->get()
                ->flatMap(fn ($portfolio) => $this->portfolios->holdings($portfolio)->map(fn (array $row): int => $row['stock']->id))
                ->unique()->values()->all();

            $query->whereIn('stock_id', $held);
        }

        return $query->get();
    }
}
