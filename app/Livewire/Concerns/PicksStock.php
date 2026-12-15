<?php

namespace App\Livewire\Concerns;

use App\Models\Stock;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Ticker search for a form: the user types, picks a result, and the component holds the chosen stock id.
 */
trait PicksStock
{
    public string $stockQuery = '';

    public ?int $stockId = null;

    public function pickStock(int $stockId): void
    {
        $stock = Stock::query()->active()->find($stockId);

        if ($stock !== null) {
            $this->stockId = $stock->id;
            $this->stockQuery = $stock->ticker;
        }
    }

    public function clearStock(): void
    {
        $this->stockId = null;
        $this->stockQuery = '';
    }

    public function updatedStockQuery(): void
    {
        $this->stockId = null;
    }

    /**
     * @return Collection<int, Stock>
     */
    public function getStockResultsProperty(): Collection
    {
        if ($this->stockId !== null || trim($this->stockQuery) === '') {
            return collect();
        }

        return Stock::query()->active()->search($this->stockQuery)->orderBy('ticker')->limit(6)->get(['id', 'ticker', 'name']);
    }

    /**
     * Shows a service's validation errors under the form fields, whose keys are prefixed (e.g. `form.lots`).
     */
    protected function showServiceErrors(ValidationException $exception, string $prefix): void
    {
        $this->resetErrorBag();

        foreach ($exception->errors() as $field => $messages) {
            $this->addError($prefix.'.'.$field, $messages[0]);
        }
    }
}
