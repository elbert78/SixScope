<?php

namespace App\Livewire;

use App\Models\SavedScreen;
use App\Support\StockScreen;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Screener extends Component
{
    use WithPagination;

    /** Results per page (SCR-6). */
    public const PER_PAGE = 50;

    /** Filterable indicators; labels live in `screener.indicators.<key>`. */
    public const INDICATORS = ['market_cap', 'pe', 'dividend_yield', 'revenue_growth'];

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
        $this->resetPage();
        $this->normalize();
        $this->validateFilters();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSortBy(): void
    {
        $this->resetPage();
        $this->normalize();
    }

    public function updatedSortDirection(): void
    {
        $this->resetPage();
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

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->resetPage();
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
        $this->resetPage();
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
        foreach (self::INDICATORS as $key) {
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
        foreach (self::INDICATORS as $key) {
            $rules["filters.{$key}_min"] = ['nullable', 'numeric'];
            $rules["filters.{$key}_max"] = ['nullable', 'numeric'];
        }

        $validator = Validator::make(['filters' => $this->filters], $rules, [], $this->attributeLabels());

        $validator->after(function ($validator) {
            foreach (self::INDICATORS as $key) {
                $label = __('screener.indicators.'.$key);
                $min = $this->filters["{$key}_min"] ?? '';
                $max = $this->filters["{$key}_max"] ?? '';
                if (is_numeric($min) && is_numeric($max) && (float) $min > (float) $max) {
                    $validator->errors()->add("filters.{$key}_min", __('screener.min_greater_than_max', ['indicator' => $label]));
                }
            }
        });

        return $validator;
    }

    /** @return array<string, string> */
    private function attributeLabels(): array
    {
        $labels = [];
        foreach (self::INDICATORS as $key) {
            $label = __('screener.indicators.'.$key);
            $labels["filters.{$key}_min"] = __('screener.minimum_indicator', ['indicator' => $label]);
            $labels["filters.{$key}_max"] = __('screener.maximum_indicator', ['indicator' => $label]);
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

        $stocks = StockScreen::query($filters, $this->search, $this->sortBy ?: null, $this->sortDirection)->paginate(self::PER_PAGE);

        return view('livewire.screener', [
            'stocks' => $stocks,
            'savedScreens' => Auth::check() ? Auth::user()->savedScreens()->orderBy('name')->get() : collect(),
            'columns' => [
                'ticker' => __('screener.columns.ticker'), 'name' => __('screener.columns.name'), 'sector' => null,
                'price' => __('screener.columns.price'), 'price_change_percent' => __('screener.columns.change'),
                'market_cap' => __('screener.columns.market_cap'), 'pe_ratio' => __('screener.columns.pe'),
                'dividend_yield' => __('screener.columns.dividend_yield'), 'revenue_growth' => __('screener.columns.revenue_growth'),
            ],
        ])->layout('components.layouts.app', [
            'title' => __('screener.title'),
            'breadcrumbs' => [__('nav.groups.main'), __('screener.title')],
        ]);
    }
}
