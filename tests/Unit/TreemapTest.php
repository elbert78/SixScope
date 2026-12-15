<?php

namespace Tests\Unit;

use App\Support\Treemap;
use PHPUnit\Framework\TestCase;

class TreemapTest extends TestCase
{
    public function test_it_returns_nothing_for_no_items_or_an_empty_area(): void
    {
        $this->assertSame([], Treemap::layout([], 0, 0, 100, 100));
        $this->assertSame([], Treemap::layout([['key' => 'a', 'value' => 5]], 0, 0, 0, 100));
    }

    public function test_it_skips_items_without_a_positive_value(): void
    {
        $rects = Treemap::layout([['key' => 'a', 'value' => 5], ['key' => 'b', 'value' => 0], ['key' => 'c', 'value' => -1]], 0, 0, 100, 50);

        $this->assertCount(1, $rects);
        $this->assertEqualsWithDelta(5000, $rects[0]['width'] * $rects[0]['height'], 0.001);
    }

    public function test_areas_are_proportional_and_fill_the_rectangle_without_overlap(): void
    {
        $values = [6, 6, 4, 3, 2, 2, 1];
        $items = array_map(fn (int $value, int $index): array => ['key' => $index, 'value' => $value], $values, array_keys($values));
        $rects = Treemap::layout($items, 10, 20, 200, 100);

        $this->assertCount(7, $rects);
        $this->assertEqualsWithDelta(200 * 100, array_sum(array_map(fn (array $r): float => $r['width'] * $r['height'], $rects)), 0.001);

        foreach ($rects as $rect) {
            $this->assertEqualsWithDelta($values[$rect['key']] / array_sum($values) * 20000, $rect['width'] * $rect['height'], 0.001);
            $this->assertGreaterThanOrEqual(10 - 0.001, $rect['x']);
            $this->assertGreaterThanOrEqual(20 - 0.001, $rect['y']);
            $this->assertLessThanOrEqual(210 + 0.001, $rect['x'] + $rect['width']);
            $this->assertLessThanOrEqual(120 + 0.001, $rect['y'] + $rect['height']);
        }

        foreach ($rects as $i => $a) {
            foreach (array_slice($rects, $i + 1) as $b) {
                $overlapX = min($a['x'] + $a['width'], $b['x'] + $b['width']) - max($a['x'], $b['x']);
                $overlapY = min($a['y'] + $a['height'], $b['y'] + $b['height']) - max($a['y'], $b['y']);
                $this->assertFalse($overlapX > 0.001 && $overlapY > 0.001, 'Rectangles overlap');
            }
        }
    }

    public function test_the_largest_item_comes_first_and_a_single_item_fills_the_area(): void
    {
        $rects = Treemap::layout([['key' => 'small', 'value' => 1], ['key' => 'big', 'value' => 9]], 0, 0, 100, 100);

        $this->assertSame('big', $rects[0]['key']);

        $single = Treemap::layout([['key' => 'only', 'value' => 3]], 5, 5, 40, 30);
        $this->assertEqualsWithDelta(['x' => 5.0, 'y' => 5.0, 'width' => 40.0, 'height' => 30.0], array_diff_key($single[0], ['key' => 1]), 0.001);
    }

    public function test_tiles_stay_reasonably_square(): void
    {
        $items = array_map(fn (int $i): array => ['key' => $i, 'value' => 10 + $i], range(0, 15));

        foreach (Treemap::layout($items, 0, 0, 200, 100) as $rect) {
            $ratio = max($rect['width'], $rect['height']) / min($rect['width'], $rect['height']);
            $this->assertLessThan(4, $ratio);
        }
    }
}
