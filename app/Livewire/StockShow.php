<?php

namespace App\Livewire;

use App\Models\Stock;
use Livewire\Component;

class StockShow extends Component
{
    public Stock $stock;

    public function render()
    {
        return view('livewire.stock-show')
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
