<?php

namespace App\Services\Portfolio;

use Illuminate\Validation\ValidationException;

/**
 * PF-3: a sell would take a holding below zero on some date (including via a back-dated or edited Transaction).
 * It is a ValidationException on the "lots" field; the UI can localise from the public properties.
 */
class SellExceedsHoldingException extends ValidationException
{
    public int $stockId;

    public string $date;

    public int $requested;

    public int $available;

    public static function on(int $stockId, string $date, int $requested, int $available): static
    {
        $exception = static::withMessages([
            'lots' => "Cannot sell {$requested} shares on {$date}: only {$available} are held then.",
        ]);
        $exception->stockId = $stockId;
        $exception->date = $date;
        $exception->requested = $requested;
        $exception->available = $available;

        return $exception;
    }
}
