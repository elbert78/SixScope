<?php

namespace App\Services\StockData\TradingView;

use App\Services\StockData\StockDataUnavailableException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Reads the unofficial, keyless TradingView scanner for the Indonesian market (about 10 minutes delayed).
 * It never retries: the caller serves the stored data and tries again after its backoff.
 */
class TradingViewScanner
{
    /** Scanner columns, in the order of the values it returns. */
    public const COLUMNS = [
        'description', 'close', 'change_abs', 'open', 'high', 'low', 'volume', 'Value.Traded', 'market_cap_basic',
        'sector', 'industry', 'time',
        'price_earnings_ttm', 'price_book_fq', 'price_sales_current', 'enterprise_value_ebitda_ttm',
        'earnings_per_share_basic_ttm', 'book_value_per_share_fq', 'dps_common_stock_prim_issue_fy',
        'return_on_equity', 'return_on_assets', 'gross_margin', 'operating_margin', 'net_margin',
        'total_revenue_yoy_growth_ttm', 'net_income_yoy_growth_ttm', 'debt_to_equity', 'current_ratio',
        'total_debt', 'cash_n_short_term_invest_fq', 'dividends_yield_current', 'dividend_payout_ratio_ttm',
        'price_52_week_high', 'price_52_week_low', 'average_volume_90d_calc', 'beta_1_year',
        'total_shares_outstanding', 'float_shares_outstanding',
        'earnings_release_next_date', 'dividend_ex_date_upcoming', 'dividend_amount_upcoming', 'dividend_ex_date_recent',
    ];

    /**
     * Every common stock on the IDX, keyed by ticker.
     *
     * @return array<string, ScannerRow>
     *
     * @throws StockDataUnavailableException
     */
    public function stocks(): array
    {
        return $this->scan([
            'filter' => [['left' => 'type', 'operation' => 'equal', 'right' => 'stock']],
            'range' => [0, 2000],
        ]);
    }

    /**
     * The given symbols, keyed by ticker (stocks as "BBCA", indices as "COMPOSITE").
     *
     * @param  list<string>  $symbols  e.g. "IDX:BBCA", "IDX:COMPOSITE"
     * @return array<string, ScannerRow>
     *
     * @throws StockDataUnavailableException
     */
    public function symbols(array $symbols): array
    {
        return $this->scan(['symbols' => ['tickers' => array_values($symbols)]]);
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, ScannerRow>
     *
     * @throws StockDataUnavailableException
     */
    private function scan(array $query): array
    {
        try {
            $response = Http::acceptJson()
                ->withUserAgent((string) config('stockdata.tradingview.user_agent', 'Mozilla/5.0'))
                ->timeout((int) config('stockdata.tradingview.timeout', 10))
                ->post((string) config('stockdata.tradingview.url'), ['columns' => self::COLUMNS] + $query);
        } catch (ConnectionException $e) {
            throw new StockDataUnavailableException("Could not reach the TradingView scanner: {$e->getMessage()}");
        }

        if (! $response->successful()) {
            throw new StockDataUnavailableException("The TradingView scanner responded with HTTP {$response->status()}.");
        }

        $data = $response->json('data');

        if (! is_array($data)) {
            throw new StockDataUnavailableException('The TradingView scanner returned an unexpected response.');
        }

        $rows = [];

        foreach ($data as $item) {
            if (! is_array($item) || ! is_string($item['s'] ?? null) || ! is_array($item['d'] ?? null)) {
                continue;
            }

            $row = ScannerRow::make($item['s'], self::COLUMNS, $item['d']);

            if ($row->ticker !== '') {
                $rows[$row->ticker] = $row;
            }
        }

        return $rows;
    }
}
