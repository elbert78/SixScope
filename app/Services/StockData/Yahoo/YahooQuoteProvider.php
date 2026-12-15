<?php

namespace App\Services\StockData\Yahoo;

use App\Services\StockData\Quote;
use App\Services\StockData\QuoteProvider;
use App\Services\StockData\StockDataUnavailableException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

class YahooQuoteProvider implements QuoteProvider
{
    public function __construct(private readonly YahooClient $client) {}

    public function quotes(array $symbols): array
    {
        $quotes = [];
        $batchSize = max(1, (int) config('stockdata.yahoo.quote_batch_size', 50));

        foreach (array_chunk(array_values(array_unique($symbols)), $batchSize) as $batch) {
            $yahooSymbols = array_map(YahooClient::symbol(...), $batch);

            $response = $this->client->get(YahooClient::QUOTE_URL, ['symbols' => implode(',', $yahooSymbols)], withCrumb: true);
            $results = $response->json('quoteResponse.result');

            if (! is_array($results)) {
                throw new StockDataUnavailableException('Yahoo returned no quote data.');
            }

            $requested = array_combine($yahooSymbols, $batch);

            foreach ($results as $result) {
                $yahooSymbol = strtoupper((string) Arr::get($result, 'symbol'));

                if (! isset($requested[$yahooSymbol]) || ! ($quote = $this->map($requested[$yahooSymbol], $result))) {
                    continue;
                }

                $quotes[$requested[$yahooSymbol]] = $quote;
            }
        }

        return $quotes;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function map(string $symbol, array $data): ?Quote
    {
        $price = $this->number($data['regularMarketPrice'] ?? null);
        $time = $data['regularMarketTime'] ?? null;

        if ($price === null || ! is_numeric($time)) {
            return null;
        }

        $volume = $this->number($data['regularMarketVolume'] ?? null);
        $pe = $this->number($data['trailingPE'] ?? null);
        $pb = $this->number($data['priceToBook'] ?? null);

        return new Quote(
            symbol: $symbol,
            name: Arr::get($data, 'longName') ?: Arr::get($data, 'shortName'),
            price: $price,
            open: $this->number($data['regularMarketOpen'] ?? null),
            high: $this->number($data['regularMarketDayHigh'] ?? null),
            low: $this->number($data['regularMarketDayLow'] ?? null),
            volume: $volume === null ? null : (int) $volume,
            value: $volume === null ? null : round($price * $volume),
            previousClose: $this->number($data['regularMarketPreviousClose'] ?? null),
            marketCap: $this->number($data['marketCap'] ?? null),
            trailingPe: $pe === null || $pe <= 0 ? null : $pe,
            priceToBook: $pb === null || $pb <= 0 ? null : $pb,
            asOf: CarbonImmutable::createFromTimestampUTC((int) $time)->setTimezone((string) config('app.timezone')),
        );
    }

    private function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
