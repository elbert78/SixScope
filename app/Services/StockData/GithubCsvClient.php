<?php

namespace App\Services\StockData;

use Illuminate\Support\Facades\Http;

class GithubCsvClient
{
    public function __construct(private readonly ResilientRequest $resilient) {}

    /**
     * @return list<array<string, string>>
     *
     * @throws StockDataUnavailableException
     */
    public function rows(string $url): array
    {
        $response = $this->resilient->send(
            fn () => Http::timeout((int) config('stockdata.sources.timeout', 15))->get($url),
            'GitHub',
            backoffSeconds: [],
        );

        return Csv::rows($response->body());
    }
}
