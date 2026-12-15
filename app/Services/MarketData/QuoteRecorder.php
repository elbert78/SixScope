<?php

namespace App\Services\MarketData;

use App\Models\IntradayPoint;
use App\Models\MarketIndex;
use App\Models\Stock;
use App\Models\StockQuote;
use App\Services\StockData\Quote;

/**
 * Stores a Quote: the latest Quote row, the stocks columns the pages read today, and one Intraday Point.
 */
class QuoteRecorder
{
    public function recordStock(Stock $stock, Quote $quote): void
    {
        StockQuote::updateOrCreate(['stock_id' => $stock->id], [
            'price' => $quote->price,
            'open' => $quote->open,
            'high' => $quote->high,
            'low' => $quote->low,
            'volume' => $quote->volume,
            'value' => $quote->value,
            'previous_close' => $quote->previousClose,
            'as_of' => $quote->asOf,
        ]);

        $stock->forceFill([
            'price' => $quote->price,
            'previous_close' => $quote->previousClose,
            'market_cap' => $quote->marketCap ?? $stock->market_cap,
            'pe_ratio' => $quote->trailingPe,
            'pb_ratio' => $quote->priceToBook,
            'data_date' => $quote->asOf->setTimezone(TradingCalendar::TIMEZONE)->toDateString(),
            'as_of' => $quote->asOf,
        ])->save();

        $this->point(['stock_id' => $stock->id], $quote);
    }

    public function recordIndex(MarketIndex $index, Quote $quote): void
    {
        $index->forceFill([
            'value' => $quote->price,
            'previous_close' => $quote->previousClose,
            'data_date' => $quote->asOf->setTimezone(TradingCalendar::TIMEZONE)->toDateString(),
            'as_of' => $quote->asOf,
        ])->save();

        $this->point(['market_index_id' => $index->id], $quote);
    }

    /**
     * @param  array<string, int>  $owner
     */
    private function point(array $owner, Quote $quote): void
    {
        IntradayPoint::updateOrCreate($owner + ['as_of' => $quote->asOf], [
            'price' => $quote->price,
            'volume' => $quote->volume,
        ]);
    }
}
