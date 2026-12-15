<?php

namespace App\Services\StockData;

class GithubUniverseSource implements UniverseSource
{
    public function __construct(private readonly GithubCsvClient $client) {}

    public function issuers(): array
    {
        $entries = [];

        foreach ($this->client->rows((string) config('stockdata.sources.universe_url')) as $row) {
            $ticker = strtoupper(preg_replace('/\.JK$/i', '', $row['symbol'] ?? ''));

            if (preg_match('/^[A-Z0-9]{1,10}$/', $ticker) !== 1) {
                continue;
            }

            $entries[$ticker] = new UniverseEntry($ticker, $row['name'] ?? '' ?: $ticker);
        }

        return array_values($entries);
    }
}
