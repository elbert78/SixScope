<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * Price Change (see GLOSSARY): latest price minus previous close, in rupiah and percent.
 * Requires the model to have `price` (or `value`) and `previous_close` attributes.
 */
trait HasPriceChange
{
    abstract protected function latestLevel(): ?float;

    protected function priceChange(): Attribute
    {
        return Attribute::get(function (): ?float {
            $latest = $this->latestLevel();
            $previous = $this->previous_close;

            return $latest === null || $previous === null ? null : $latest - (float) $previous;
        });
    }

    protected function priceChangePercent(): Attribute
    {
        return Attribute::get(function (): ?float {
            $latest = $this->latestLevel();
            $previous = $this->previous_close;

            if ($latest === null || $previous === null || (float) $previous == 0.0) {
                return null;
            }

            return ($latest - (float) $previous) / (float) $previous * 100;
        });
    }
}
