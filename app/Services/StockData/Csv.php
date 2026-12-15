<?php

namespace App\Services\StockData;

/**
 * Parses the fzn0x/idx CSV files: lines starting with "#" are comments, the first data line is the header.
 */
final class Csv
{
    /**
     * @return list<array<string, string>> rows keyed by header name
     */
    public static function rows(string $body): array
    {
        $header = null;
        $rows = [];

        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $cells = array_map('trim', str_getcsv($line, escape: ''));

            if ($header === null) {
                $header = array_map('strtolower', $cells);

                continue;
            }

            $rows[] = array_combine($header, array_pad(array_slice($cells, 0, count($header)), count($header), ''));
        }

        return $rows;
    }
}
