<?php

namespace App\Support;

/**
 * Heatmap tile colour (MKT-2, Overview heatmap): the positive or negative token mixed into the neutral tile surface along a
 * continuous ramp, about 15% at ±0.5%, 25% at ±1% and the 45% maximum from ±3%, so white labels keep their contrast.
 * An exact (rounded) zero or a missing change is the neutral tile.
 */
final class HeatmapColour
{
    /** Change % at which a tile reaches its strongest colour; also the end points of the legend. */
    public const FULL_COLOUR_AT = 3.0;

    /** Strongest share of the change colour mixed into a tile. */
    public const MAX_STRENGTH = 45.0;

    /** @var list<array{0: float, 1: float}> Ramp stops: [absolute change %, colour share %], interpolated linearly. */
    private const STOPS = [[0.0, 0.0], [0.5, 15.0], [1.0, 25.0], [self::FULL_COLOUR_AT, self::MAX_STRENGTH]];

    public const NEUTRAL = 'background-color: var(--color-navy-600)';

    /**
     * Share of the change colour (0-45) for a change in percent.
     */
    public static function strength(float $change): float
    {
        $magnitude = abs($change);

        for ($stop = 1; $stop < count(self::STOPS); $stop++) {
            [$toChange, $toStrength] = self::STOPS[$stop];

            if ($magnitude <= $toChange) {
                [$fromChange, $fromStrength] = self::STOPS[$stop - 1];

                return $fromStrength + ($magnitude - $fromChange) / ($toChange - $fromChange) * ($toStrength - $fromStrength);
            }
        }

        return self::MAX_STRENGTH;
    }

    /**
     * Inline style for a tile with this change.
     */
    public static function style(?float $change): string
    {
        if ($change === null || round($change, 2) == 0.0) {
            return self::NEUTRAL;
        }

        return self::mix($change > 0 ? 'positive' : 'negative', self::strength($change));
    }

    /**
     * Inline style for the diverging legend bar: strongest negative, neutral at zero, strongest positive.
     */
    public static function legendStyle(): string
    {
        $negative = 'color-mix(in oklab, var(--color-negative) '.self::percent(self::MAX_STRENGTH).'%, var(--color-navy-600))';
        $positive = 'color-mix(in oklab, var(--color-positive) '.self::percent(self::MAX_STRENGTH).'%, var(--color-navy-600))';

        return "background-image: linear-gradient(to right, {$negative}, var(--color-navy-600), {$positive})";
    }

    private static function mix(string $token, float $strength): string
    {
        return 'background-color: color-mix(in oklab, var(--color-'.$token.') '.self::percent($strength).'%, var(--color-navy-600))';
    }

    private static function percent(float $strength): string
    {
        return rtrim(rtrim(number_format($strength, 1, '.', ''), '0'), '.');
    }
}
