<?php

namespace App\Services\News;

use App\Enums\NewsMatchType;
use App\Models\Stock;

/**
 * Finds the active Stocks a News Item is about (NEWS-4). Two matches:
 *  - Ticker: the code as a whole uppercase word (case-sensitive), unless it is on config('news.tagging.ticker_stoplist').
 *  - Name: the short name (company name without "PT", "Tbk", "(Persero)") as a whole phrase, case-insensitive,
 *    only when it has enough words or characters to be distinctive.
 * The Stock index is loaded on first use, so a long-lived instance sees the Universe as it was then.
 */
class NewsTagger
{
    /** @var array<string, int>|null ticker => stock id */
    private ?array $tickers = null;

    /** @var array<string, int>|null padded normalized short name => stock id */
    private ?array $names = null;

    /**
     * @return array<int, NewsMatchType> stock id => how it matched (a ticker match wins over a name match)
     */
    public function tag(string $headline, ?string $snippet): array
    {
        $this->load();
        $text = $headline.' '.($snippet ?? '');
        $matches = [];

        if (preg_match_all('/\b[A-Z0-9]{2,6}\b/', $text, $found) > 0) {
            foreach (array_unique($found[0]) as $word) {
                if (isset($this->tickers[$word])) {
                    $matches[$this->tickers[$word]] = NewsMatchType::Ticker;
                }
            }
        }

        $haystack = ' '.self::normalize($text).' ';

        foreach ($this->names as $phrase => $stockId) {
            if (! isset($matches[$stockId]) && str_contains($haystack, $phrase)) {
                $matches[$stockId] = NewsMatchType::Name;
            }
        }

        return $matches;
    }

    /**
     * "PT Bank Central Asia Tbk" and "TELKOM INDONESIA (Persero) Tbk." become "bank central asia" and "telkom indonesia".
     */
    public static function shortName(string $name): string
    {
        $name = preg_replace('/\(\s*persero\s*\)/i', ' ', $name);
        $name = preg_replace('/\bTbk\b\.?/i', ' ', (string) $name);
        $name = preg_replace('/^\s*PT\.?\s+/i', '', (string) $name);

        return self::normalize((string) $name);
    }

    private static function normalize(string $text): string
    {
        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)));
    }

    private function load(): void
    {
        if ($this->tickers !== null) {
            return;
        }

        $stoplist = array_map('strtoupper', (array) config('news.tagging.ticker_stoplist', []));
        $minWords = (int) config('news.tagging.short_name_min_words', 2);
        $minChars = (int) config('news.tagging.short_name_min_chars', 5);
        $this->tickers = [];
        $this->names = [];

        foreach (Stock::query()->active()->get(['id', 'ticker', 'name']) as $stock) {
            if (! in_array(strtoupper($stock->ticker), $stoplist, true)) {
                $this->tickers[strtoupper($stock->ticker)] = $stock->id;
            }

            $short = self::shortName((string) $stock->name);
            $words = $short === '' ? 0 : substr_count($short, ' ') + 1;

            if ($words >= $minWords || mb_strlen($short) >= $minChars) {
                $this->names[' '.$short.' '] = $stock->id;
            }
        }
    }
}
