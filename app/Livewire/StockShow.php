<?php

namespace App\Livewire;

use App\Models\Stock;
use Livewire\Component;

class StockShow extends Component
{
    public Stock $stock;

    public function render()
    {
        return view('livewire.stock-show')->title($this->stock->ticker.' - '.$this->stock->name);
    }
}
