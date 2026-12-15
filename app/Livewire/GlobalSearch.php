<?php

namespace App\Livewire;

use App\Models\Stock;
use Illuminate\Support\Collection;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $query = '';

    /**
     * @return Collection<int, Stock>
     */
    public function getResultsProperty(): Collection
    {
        if (trim($this->query) === '') {
            return collect();
        }

        return Stock::active()->search($this->query)->orderBy('ticker')->limit(8)->get(['id', 'ticker', 'name']);
    }

    public function render()
    {
        return view('livewire.global-search', ['results' => $this->results]);
    }
}
