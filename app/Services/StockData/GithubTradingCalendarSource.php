<?php

namespace App\Services\StockData;

use Carbon\CarbonImmutable;
use Throwable;

class GithubTradingCalendarSource implements TradingCalendarSource
{
    public function __construct(private readonly GithubCsvClient $client) {}

    public function holidays(): array
    {
        $holidays = [];

        foreach ($this->client->rows((string) config('stockdata.sources.holidays_url')) as $row) {
            try {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $row['date'] ?? '')->toDateString();
            } catch (Throwable) {
                continue;
            }

            $holidays[$date] = new Holiday($date, $row['name_en'] ?? '' ?: ($row['name'] ?? 'Holiday'));
        }

        return array_values($holidays);
    }
}
