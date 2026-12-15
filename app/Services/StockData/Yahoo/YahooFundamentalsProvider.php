<?php

namespace App\Services\StockData\Yahoo;

use App\Services\StockData\Fundamentals;
use App\Services\StockData\FundamentalsProvider;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Maps Yahoo v10 quoteSummary and the fundamentals timeseries to a Fundamentals DTO (DATA-8, STK-3).
 * Numeric fields are {"raw": n, "fmt": "..."} objects, empty when missing; every read is defensive.
 */
class YahooFundamentalsProvider implements FundamentalsProvider
{
    public const SUMMARY_URL = 'https://query1.finance.yahoo.com/v10/finance/quoteSummary/';

    public const TIMESERIES_URL = 'https://query1.finance.yahoo.com/ws/fundamentals-timeseries/v1/finance/timeseries/';

    private const MODULES = 'price,summaryDetail,defaultKeyStatistics,financialData,assetProfile,majorHoldersBreakdown,calendarEvents,incomeStatementHistoryQuarterly,balanceSheetHistoryQuarterly,cashflowStatementHistoryQuarterly';

    private const TIMESERIES_TYPES = 'annualNetIncome,quarterlyNetIncome,quarterlyTotalAssets,quarterlyStockholdersEquity,annualStockholdersEquity,annualTotalAssets,quarterlyOperatingCashFlow';

    /** Statement modules in the quoteSummary: module => [list key, statement]. */
    private const STATEMENT_MODULES = [
        'incomeStatementHistoryQuarterly' => ['incomeStatementHistory', 'income'],
        'balanceSheetHistoryQuarterly' => ['balanceSheetStatements', 'balance'],
        'cashflowStatementHistoryQuarterly' => ['cashflowStatements', 'cashflow'],
    ];

    /** Yahoo camelCase field => our line item, where the generic snake_case would be too long or unclear. */
    private const LINE_ITEM_ALIASES = [
        'totalStockholderEquity' => 'total_equity',
        'totalCashFromOperatingActivities' => 'operating_cash_flow',
    ];

    /** Timeseries type suffix => [statement, line item]. */
    private const TIMESERIES_ITEMS = [
        'NetIncome' => ['income', 'net_income'],
        'TotalAssets' => ['balance', 'total_assets'],
        'StockholdersEquity' => ['balance', 'total_equity'],
        'OperatingCashFlow' => ['cashflow', 'operating_cash_flow'],
    ];

    public function __construct(private readonly YahooClient $client) {}

    public function fundamentals(string $symbol): ?Fundamentals
    {
        $yahooSymbol = YahooClient::symbol($symbol);

        $response = $this->client->get(self::SUMMARY_URL.$yahooSymbol, ['modules' => self::MODULES], withCrumb: true, allowStatuses: [400, 404]);
        $summary = $response->json('quoteSummary.result.0');

        if (! $response->successful() || ! is_array($summary) || $summary === []) {
            return null;
        }

        $timeseries = $this->client->get(self::TIMESERIES_URL.$yahooSymbol, [
            'symbol' => $yahooSymbol,
            'type' => self::TIMESERIES_TYPES,
            'period1' => now()->subYears(5)->timestamp,
            'period2' => now()->timestamp,
        ], allowStatuses: [400, 404]);

        $series = $timeseries->successful() ? $this->parseTimeseries((array) $timeseries->json('timeseries.result')) : [];

        return $this->map($symbol, $summary, $series);
    }

    /**
     * @param  array<string, mixed>  $summary
     * @param  array<string, list<array{date: string, value: float, annual: bool}>>  $series  keyed by "statement.line_item"
     */
    public function map(string $symbol, array $summary, array $series): Fundamentals
    {
        $price = $this->number($summary, ['price.regularMarketPrice', 'financialData.currentPrice']);
        $eps = $this->number($summary, ['defaultKeyStatistics.trailingEps']);
        $pe = $this->number($summary, ['summaryDetail.trailingPE']);
        $dps = $this->number($summary, ['summaryDetail.trailingAnnualDividendRate', 'summaryDetail.dividendRate']);
        $dividendYield = $this->percent($summary, ['summaryDetail.dividendYield', 'summaryDetail.trailingAnnualDividendYield']);
        $der = $this->number($summary, ['financialData.debtToEquity']);

        $exDividend = $this->date(Arr::get($summary, 'summaryDetail.exDividendDate'))
            ?? $this->date(Arr::get($summary, 'calendarEvents.exDividendDate'));

        $ratios = [
            'price' => $price,
            'market_cap' => $this->number($summary, ['summaryDetail.marketCap', 'price.marketCap']),
            'pe' => $pe === null || $pe <= 0 ? null : $pe,
            'pbv' => $this->number($summary, ['defaultKeyStatistics.priceToBook']),
            'ps' => $this->number($summary, ['summaryDetail.priceToSalesTrailing12Months']),
            'ev_ebitda' => $this->number($summary, ['defaultKeyStatistics.enterpriseToEbitda']),
            'earnings_yield' => $eps !== null && $eps > 0 && $price !== null && $price > 0 ? round($eps / $price * 100, 4) : null,
            'eps' => $eps,
            'bvps' => $this->number($summary, ['defaultKeyStatistics.bookValue']),
            'dps' => $dps,
            'roe' => $this->percent($summary, ['financialData.returnOnEquity']),
            'roa' => $this->percent($summary, ['financialData.returnOnAssets']),
            'gross_margin' => $this->percent($summary, ['financialData.grossMargins']),
            'operating_margin' => $this->percent($summary, ['financialData.operatingMargins']),
            'net_margin' => $this->percent($summary, ['financialData.profitMargins']),
            'revenue_growth' => $this->percent($summary, ['financialData.revenueGrowth']),
            'earnings_growth' => $this->percent($summary, ['financialData.earningsGrowth']),
            'net_income_cagr_3y' => $this->cagr($series['income.net_income'] ?? []),
            // Yahoo reports debtToEquity as a percentage (45.3), SixScope stores the ratio (0.453).
            'der' => $der === null ? null : round($der / 100, 4),
            'current_ratio' => $this->number($summary, ['financialData.currentRatio']),
            'total_debt' => $this->number($summary, ['financialData.totalDebt']),
            'total_cash' => $this->number($summary, ['financialData.totalCash']),
            // A stock that pays no dividend has a Dividend Yield of 0%, not Missing.
            'dividend_yield' => $dividendYield ?? ($dps !== null && $price !== null && $price > 0 ? round($dps / $price * 100, 4) : 0.0),
            'payout_ratio' => $this->percent($summary, ['summaryDetail.payoutRatio']),
            'last_ex_dividend_date' => $exDividend,
            'week52_high' => $this->number($summary, ['summaryDetail.fiftyTwoWeekHigh']),
            'week52_low' => $this->number($summary, ['summaryDetail.fiftyTwoWeekLow']),
            'avg_volume_3m' => $this->number($summary, ['summaryDetail.averageVolume', 'price.averageDailyVolume3Month']),
            'beta' => $this->number($summary, ['summaryDetail.beta', 'defaultKeyStatistics.beta']),
            'shares_outstanding' => $this->number($summary, ['defaultKeyStatistics.sharesOutstanding']),
            'float_shares' => $this->number($summary, ['defaultKeyStatistics.floatShares']),
        ];

        $institutionsCount = $this->number($summary, ['majorHoldersBreakdown.institutionsCount']);

        $earningsDates = array_values(array_filter(array_map(
            $this->date(...),
            (array) Arr::get($summary, 'calendarEvents.earnings.earningsDate', []),
        )));
        sort($earningsDates);

        return new Fundamentals(
            symbol: $symbol,
            sector: $this->text(Arr::get($summary, 'assetProfile.sector')),
            industry: $this->text(Arr::get($summary, 'assetProfile.industry')),
            description: $this->text(Arr::get($summary, 'assetProfile.longBusinessSummary')),
            ratios: $ratios,
            ownership: [
                'insiders_pct' => $this->percent($summary, ['majorHoldersBreakdown.insidersPercentHeld']),
                'institutions_pct' => $this->percent($summary, ['majorHoldersBreakdown.institutionsPercentHeld']),
                'institutions_float_pct' => $this->percent($summary, ['majorHoldersBreakdown.institutionsFloatPercentHeld']),
                'institutions_count' => $institutionsCount === null ? null : (int) $institutionsCount,
            ],
            statements: $this->statements($summary, $series),
            nextEarningsDate: $earningsDates[0] ?? null,
            nextExDividendDate: $this->date(Arr::get($summary, 'calendarEvents.exDividendDate')),
        );
    }

    /**
     * Quarterly statements from the quoteSummary modules, overlaid with the timeseries (annual and quarterly).
     *
     * @param  array<string, mixed>  $summary
     * @param  array<string, list<array{date: string, value: float, annual: bool}>>  $series
     * @return list<array{statement: string, period: string, period_end: string, line_item: string, value: float}>
     */
    private function statements(array $summary, array $series): array
    {
        $rows = [];

        foreach (self::STATEMENT_MODULES as $module => [$listKey, $statement]) {
            foreach ((array) Arr::get($summary, "{$module}.{$listKey}", []) as $entry) {
                $periodEnd = is_array($entry) ? $this->date($entry['endDate'] ?? null) : null;

                if ($periodEnd === null) {
                    continue;
                }

                foreach ($entry as $field => $value) {
                    $number = $this->raw($value);

                    if ($number === null || in_array($field, ['maxAge', 'endDate'], true)) {
                        continue;
                    }

                    $lineItem = self::LINE_ITEM_ALIASES[$field] ?? Str::snake((string) $field);
                    $rows["{$statement}|quarterly|{$periodEnd}|{$lineItem}"] = [
                        'statement' => $statement, 'period' => 'quarterly', 'period_end' => $periodEnd, 'line_item' => $lineItem, 'value' => $number,
                    ];
                }
            }
        }

        foreach ($series as $key => $points) {
            [$statement, $lineItem] = explode('.', $key, 2);

            foreach ($points as $point) {
                $period = $point['annual'] ? 'annual' : 'quarterly';
                $rows["{$statement}|{$period}|{$point['date']}|{$lineItem}"] = [
                    'statement' => $statement, 'period' => $period, 'period_end' => $point['date'], 'line_item' => $lineItem, 'value' => $point['value'],
                ];
            }
        }

        return array_values($rows);
    }

    /**
     * Annual and quarterly points are kept apart by series key: "income.net_income" is the annual series used for the CAGR,
     * and quarterly points travel in the same list flagged `annual => false`.
     *
     * @param  array<int, mixed>  $results
     * @return array<string, list<array{date: string, value: float, annual: bool}>>
     */
    private function parseTimeseries(array $results): array
    {
        $series = [];

        foreach ($results as $result) {
            if (! is_array($result)) {
                continue;
            }

            $type = Arr::get($result, 'meta.type.0');

            if (! is_string($type) || ! preg_match('/^(annual|quarterly)(.+)$/', $type, $match) || ! isset(self::TIMESERIES_ITEMS[$match[2]])) {
                continue;
            }

            [$statement, $lineItem] = self::TIMESERIES_ITEMS[$match[2]];

            foreach ((array) ($result[$type] ?? []) as $entry) {
                if (! is_array($entry) || ! isset($entry['asOfDate'])) {
                    continue;
                }

                $value = $this->raw($entry['reportedValue'] ?? null);
                $date = $this->dateString($entry['asOfDate']);

                if ($value === null || $date === null) {
                    continue;
                }

                // A trailing-twelve-month entry is not a fiscal year.
                if ($match[1] === 'annual' && isset($entry['periodType']) && $entry['periodType'] !== '12M') {
                    continue;
                }

                $series["{$statement}.{$lineItem}"][] = ['date' => $date, 'value' => $value, 'annual' => $match[1] === 'annual'];
            }
        }

        return $series;
    }

    /**
     * 3-year compound growth of annual net income: needs the latest 4 fiscal years, both ends positive.
     *
     * @param  list<array{date: string, value: float, annual: bool}>  $points
     */
    private function cagr(array $points): ?float
    {
        $annual = array_values(array_filter($points, fn (array $point): bool => $point['annual']));
        usort($annual, fn (array $a, array $b): int => strcmp($a['date'], $b['date']));
        $annual = array_slice($annual, -4);

        if (count($annual) < 4 || $annual[0]['value'] <= 0 || $annual[3]['value'] <= 0) {
            return null;
        }

        return round((($annual[3]['value'] / $annual[0]['value']) ** (1 / 3) - 1) * 100, 4);
    }

    /**
     * First present value among the dotted paths, as a float.
     *
     * @param  array<string, mixed>  $summary
     * @param  list<string>  $paths
     */
    private function number(array $summary, array $paths): ?float
    {
        foreach ($paths as $path) {
            $value = $this->raw(Arr::get($summary, $path));

            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    /**
     * A Yahoo fraction (0.21) as a percent value (21.0).
     *
     * @param  array<string, mixed>  $summary
     * @param  list<string>  $paths
     */
    private function percent(array $summary, array $paths): ?float
    {
        $value = $this->number($summary, $paths);

        return $value === null ? null : round($value * 100, 4);
    }

    /**
     * Reads a number from {"raw": n, "fmt": "..."}, a bare number or a numeric string; anything else is Missing.
     */
    private function raw(mixed $value): ?float
    {
        if (is_array($value)) {
            $value = $value['raw'] ?? null;
        }

        return is_numeric($value) && is_finite((float) $value) ? (float) $value : null;
    }

    /**
     * A Y-m-d date from {"raw": epoch, "fmt": "2026-01-28"}, an epoch or a date string.
     */
    private function date(mixed $value): ?string
    {
        if (is_array($value)) {
            // fmt is the date in the exchange's time zone; raw is an epoch that can fall on the previous UTC day.
            $value = $this->dateString($value['fmt'] ?? null) ?? ($value['raw'] ?? null);
        }

        return $this->dateString($value);
    }

    private function dateString(mixed $value): ?string
    {
        if (is_numeric($value)) {
            return CarbonImmutable::createFromTimestampUTC((int) $value)->toDateString();
        }

        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) ? substr($value, 0, 10) : null;
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
