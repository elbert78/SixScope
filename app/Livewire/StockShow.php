<?php

namespace App\Livewire;

use App\Models\Stock;
use App\Support\ChartPalette;
use App\Support\PriceRange;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Locked;
use Livewire\Component;

class StockShow extends Component
{
    public Stock $stock;

    #[Locked]
    public string $range = PriceRange::DEFAULT;

    public function setRange(string $range): void
    {
        if (! PriceRange::isValid($range)) {
            return;
        }

        $this->range = $range;
        $this->dispatch('chart-data', chart: $this->chartData()['payload']);
    }

    /**
     * @return array{availability: array<string, bool>, active: ?string, payload: array<string, mixed>, change: ?float, hasPrices: bool}
     */
    protected function chartData(): array
    {
        $bounds = $this->stock->prices()->selectRaw('MIN(date) as oldest, MAX(date) as latest')->first();
        $hasPrices = $bounds?->latest !== null;
        $oldest = $hasPrices ? CarbonImmutable::parse($bounds->oldest) : null;
        $latest = $hasPrices ? CarbonImmutable::parse($bounds->latest) : null;

        $availability = PriceRange::availability($oldest, $latest);
        $requested = PriceRange::isValid($this->range) ? $this->range : PriceRange::DEFAULT;
        $active = PriceRange::resolve($requested, $availability);

        $points = collect();

        if ($hasPrices) {
            $query = $this->stock->prices()->orderBy('date');

            if ($active !== null) {
                $query->where('date', '>=', PriceRange::start($active, $latest)->toDateString());
            }

            $points = $query->get(['date', 'close']);
        }

        $first = $points->first()?->close;
        $last = $points->last()?->close;
        $change = $first ? ($last - $first) / $first * 100 : null;

        return [
            'availability' => $availability,
            'active' => $active,
            'hasPrices' => $hasPrices,
            'change' => $points->count() >= 2 ? $change : null,
            'payload' => [
                'mode' => 'price',
                'labels' => $points->map(fn ($p) => $p->date->toDateString())->all(),
                'datasets' => [[
                    'label' => $this->stock->ticker,
                    'color' => ChartPalette::SERIES[0],
                    'data' => $points->pluck('close')->all(),
                ]],
            ],
        ];
    }

    public function render()
    {
        return view('livewire.stock-show', ['chart' => $this->chartData()])
            ->layout('components.layouts.app', [
                'title' => $this->stock->ticker.' - '.$this->stock->name,
                'breadcrumbs' => [
                    __('nav.groups.main'),
                    [__('nav.items.screener'), route('screener')],
                    $this->stock->ticker,
                ],
            ]);
    }
}
