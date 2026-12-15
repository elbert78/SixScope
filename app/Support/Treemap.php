<?php

namespace App\Support;

/**
 * Squarified treemap layout (Bruls, Huizing and van Wijk). Pure geometry, no rendering: the Markets heatmap (MKT-2)
 * calls it once for the sectors and once per sector for its stocks.
 */
final class Treemap
{
    /**
     * Fills the rectangle (x, y, width, height) with one rectangle per item, each with an area proportional to its value.
     * Items with a value of zero or less are left out. Rectangles come back largest first.
     *
     * @param  list<array{key: int|string, value: float|int}>  $items
     * @return list<array{key: int|string, x: float, y: float, width: float, height: float}>
     */
    public static function layout(array $items, float $x, float $y, float $width, float $height): array
    {
        $items = array_values(array_filter($items, fn (array $item): bool => $item['value'] > 0));
        usort($items, fn (array $a, array $b): int => $b['value'] <=> $a['value']);

        $total = array_sum(array_column($items, 'value'));

        if ($items === [] || $width <= 0 || $height <= 0 || $total <= 0) {
            return [];
        }

        $scale = $width * $height / $total;
        $areas = array_map(fn (array $item): float => $item['value'] * $scale, $items);
        $rects = [];
        $index = 0;
        $count = count($items);

        while ($index < $count) {
            $side = min($width, $height);
            $end = $index + 1;

            while ($end < $count && self::worst(array_slice($areas, $index, $end - $index + 1), $side) <= self::worst(array_slice($areas, $index, $end - $index), $side)) {
                $end++;
            }

            $rowSum = array_sum(array_slice($areas, $index, $end - $index));

            if ($width >= $height) {
                $columnWidth = $rowSum / $height;
                $cursor = $y;

                for ($i = $index; $i < $end; $i++) {
                    $rectHeight = $areas[$i] / $columnWidth;
                    $rects[] = ['key' => $items[$i]['key'], 'x' => $x, 'y' => $cursor, 'width' => $columnWidth, 'height' => $rectHeight];
                    $cursor += $rectHeight;
                }

                $x += $columnWidth;
                $width -= $columnWidth;
            } else {
                $rowHeight = $rowSum / $width;
                $cursor = $x;

                for ($i = $index; $i < $end; $i++) {
                    $rectWidth = $areas[$i] / $rowHeight;
                    $rects[] = ['key' => $items[$i]['key'], 'x' => $cursor, 'y' => $y, 'width' => $rectWidth, 'height' => $rowHeight];
                    $cursor += $rectWidth;
                }

                $y += $rowHeight;
                $height -= $rowHeight;
            }

            $index = $end;
        }

        return $rects;
    }

    /**
     * The worst (largest) aspect ratio in a row of areas laid along a side of the given length.
     *
     * @param  list<float>  $row
     */
    private static function worst(array $row, float $side): float
    {
        $sum = array_sum($row);

        if ($sum <= 0 || $side <= 0) {
            return INF;
        }

        return max($side ** 2 * max($row) / $sum ** 2, $sum ** 2 / ($side ** 2 * min($row)));
    }
}
