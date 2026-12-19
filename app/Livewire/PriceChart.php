<?php

namespace App\Livewire;

use App\Models\MarketIndex;
use App\Models\Stock;
use App\Services\MarketData\PriceChartService;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The SixScope Price Chart (CHART-1..4) of one Stock or index, drawn from Yahoo on request (cached) and the stored daily bars.
 */
class PriceChart extends Component
{
    #[Locked]
    public string $subjectType = 'stock';

    #[Locked]
    public int $subjectId = 0;

    #[Locked]
    public string $range = PriceChartService::DEFAULT;

    /** `candles` (default) draws daily ranges as candlesticks; `area` draws the close as a glowing area line (Home overview). */
    #[Locked]
    public string $presentation = 'candles';

    /** Fill a taller parent (flex column with a definite height) instead of the fixed --plot-height (min 240px). */
    #[Locked]
    public bool $grow = false;

    public function mount(Stock|MarketIndex $subject, PriceChartService $charts, string $presentation = 'candles', bool $grow = false): void
    {
        $this->presentation = $presentation === 'area' ? 'area' : 'candles';
        $this->grow = $grow;
        $this->subjectType = $subject instanceof Stock ? 'stock' : 'index';
        $this->subjectId = $subject->getKey();
        $this->range = $charts->defaultRange();
    }

    public function setRange(string $range, PriceChartService $charts): void
    {
        if (! PriceChartService::isValid($range)) {
            return;
        }

        $this->range = $range;
        $this->dispatch('chart-data', chart: $charts->build($this->subject(), $this->range)['payload'], id: $this->getId());
    }

    protected function subject(): Stock|MarketIndex
    {
        return $this->subjectType === 'stock'
            ? Stock::findOrFail($this->subjectId)
            : MarketIndex::findOrFail($this->subjectId);
    }

    public function render(PriceChartService $charts)
    {
        $subject = $this->subject();

        return view('livewire.price-chart', [
            'chart' => $charts->build($subject, $this->range),
            'subjectLabel' => $subject instanceof Stock ? $subject->ticker : $subject->name,
            'presentation' => $this->presentation,
            'grow' => $this->grow,
            'isIndex' => $subject instanceof MarketIndex,
        ]);
    }
}
