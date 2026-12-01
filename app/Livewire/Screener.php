<?php

namespace App\Livewire;

use App\Models\SavedScreen;
use App\Support\StockScreen;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Screener')]
class Screener extends Component
{
    public const INDICATORS = [
        'market_cap' => 'Market Cap (Rp T)',
        'pe' => 'P/E Ratio',
        'dividend_yield' => 'Dividend Yield (%)',
        'revenue_growth' => 'Revenue Growth (%)',
    ];

    /** @var array<string, mixed> */
    #[Url(except: [])]
    public array $filters = [];

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $sortBy = '';

    #[Url(except: 'asc')]
    public string $sortDirection = 'asc';

    public string $saveName = '';

    public bool $confirmingOverwrite = false;

    public function mount(): void
    {
        $this->normalize();
        $this->validateFilters();
    }

    public function updatedFilters(): void
    {
        $this->normalize();
        $this->validateFilters();
    }

    public function updatedSortBy(): void
    {
        $this->normalize();
    }

    public function updatedSortDirection(): void
    {
        $this->normalize();
    }

    public function sort(string $column): void
    {
        if (! in_array($column, StockScreen::SORTABLE, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    public function resetFilters(): void
    {
        $this->reset('filters', 'search', 'sortBy', 'sortDirection');
        $this->normalize();
        $this->resetErrorBag();
    }

    public function saveScreen(): void
    {
        abort_unless(Auth::check(), 403);

        $this->validateFilters();
        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $this->validate(['saveName' => ['required', 'string', 'max:60']]);

        $name = trim($this->saveName);
        $existing = Auth::user()->savedScreens()->where('name', $name)->first();

        if ($existing && ! $this->confirmingOverwrite) {
            $this->confirmingOverwrite = true;

            return;
        }

        $attributes = [
            'filters' => $this->activeFilters(),
            'sort_by' => $this->sortBy ?: null,
            'sort_direction' => $this->sortDirection,
        ];

        $existing
            ? $existing->update($attributes)
            : Auth::user()->savedScreens()->create(['name' => $name] + $attributes);

        $this->reset('saveName', 'confirmingOverwrite');
        $this->dispatch('screen-saved');
    }

    public function cancelOverwrite(): void
    {
        $this->confirmingOverwrite = false;
    }

    public function updatedSaveName(): void
    {
        $this->confirmingOverwrite = false;
    }

    public function loadScreen(int $id): void
    {
        $screen = $this->ownedScreen($id);

        $this->resetErrorBag();
        $this->filters = $screen->filters ?? [];
        $this->sortBy = (string) $screen->sort_by;
        $this->sortDirection = (string) $screen->sort_direction;
        $this->normalize();
    }

    public function deleteScreen(int $id): void
    {
        $this->ownedScreen($id)->delete();
    }

    private function ownedScreen(int $id): SavedScreen
    {
        abort_unless(Auth::check(), 403);

        $screen = SavedScreen::findOrFail($id);
        abort_unless($screen->user_id === Auth::id(), 403);

        return $screen;
    }

    private function normalize(): void
    {
        $clean = [];
        foreach (array_keys(self::INDICATORS) as $key) {
            foreach (['min', 'max'] as $bound) {
                $value = $this->filters["{$key}_{$bound}"] ?? '';
                $clean["{$key}_{$bound}"] = is_scalar($value) ? trim((string) $value) : '';
            }
        }
        $this->filters = $clean;

        if (! in_array($this->sortBy, StockScreen::SORTABLE, true)) {
            $this->sortBy = '';
        }
        if (! in_array($this->sortDirection, ['asc', 'desc'], true)) {
            $this->sortDirection = 'asc';
        }
    }

    /** @return array<string, mixed> */
    private function activeFilters(): array
    {
        return array_map(
            fn ($v) => $v + 0,
            array_filter($this->filters, fn ($v) => $v !== '' && is_numeric($v)),
        );
    }

    private function validator(): \Illuminate\Validation\Validator
    {
        $rules = [];
        foreach (self::INDICATORS as $key => $label) {
            $rules["filters.{$key}_min"] = ['nullable', 'numeric'];
            $rules["filters.{$key}_max"] = ['nullable', 'numeric'];
        }

        $validator = Validator::make(['filters' => $this->filters], $rules, [], $this->attributeLabels());

        $validator->after(function ($validator) {
            foreach (self::INDICATORS as $key => $label) {
                $min = $this->filters["{$key}_min"] ?? '';
                $max = $this->filters["{$key}_max"] ?? '';
                if (is_numeric($min) && is_numeric($max) && (float) $min > (float) $max) {
                    $validator->errors()->add("filters.{$key}_min", "{$label}: minimum cannot be greater than maximum.");
                }
            }
        });

        return $validator;
    }

    /** @return array<string, string> */
    private function attributeLabels(): array
    {
        $labels = [];
        foreach (self::INDICATORS as $key => $label) {
            $labels["filters.{$key}_min"] = "minimum {$label}";
            $labels["filters.{$key}_max"] = "maximum {$label}";
        }

        return $labels;
    }

    private function validateFilters(): void
    {
        $this->resetErrorBag();
        $validator = $this->validator();

        if ($validator->fails()) {
            $this->setErrorBag($validator->errors());
        }
    }

    public function render()
    {
        // Invalid filters (non-numeric or min > max) are not applied.
        $filters = $this->validator()->fails() ? [] : $this->filters;

        $stocks = StockScreen::query($filters, $this->search, $this->sortBy ?: null, $this->sortDirection)->get();

        return view('livewire.screener', [
            'stocks' => $stocks,
            'savedScreens' => Auth::check() ? Auth::user()->savedScreens()->orderBy('name')->get() : collect(),
            'columns' => [
                'ticker' => 'Ticker', 'name' => 'Name', 'sector' => null, 'price' => 'Price',
                'price_change_percent' => 'Change %', 'market_cap' => 'Market Cap',
                'pe_ratio' => 'P/E', 'dividend_yield' => 'Div Yield', 'revenue_growth' => 'Rev Growth',
            ],
        ]);
    }
}
