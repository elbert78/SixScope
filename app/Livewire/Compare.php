<?php

namespace App\Livewire;

use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Compare')]
class Compare extends Component
{
    public function render()
    {
        return view('livewire.compare');
    }
}
