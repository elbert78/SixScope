<?php

namespace App\Livewire;

use App\Models\SavedScreen;
use App\Models\Stock;
use App\Support\RatioCatalog;
use App\Support\StockScreen;
use Illuminate\Support\Collection;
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

    /** Filters shown without opening "More filters"; the remaining screenable Ratios sit behind it. */
    public const PRIMARY_INDICATORS = ['market_cap', 'pe', 'dividend_yield', 'revenue_growth'];

    /** Columns shown until the user picks others (SCR-4). Ticker is always shown. */
    public const DEFAULT_COLUMNS = ['ticker', 'name', 'price', 'price_change_percent', 'market_cap', 'pe', 'pbv', 'dividend_yield', 'roe'];

    /** Columns that are not Ratios. */
    public const PROFILE_COLUMNS = ['ticker', 'name', 'sector', 'industry', 'price', 'price_change_percent'];

    /**
     * Filterable Ratios, in STK-3 order; labels come from `ratios.labels.<key>`.
     *
     * @return list<string>
     */
    public static function indicators(): array
    {
        return RatioCatalog::screenable();
    }

    /**
     * Every column the picker can show, ticker first.
     *
     * @return list<string>
     */
    public static function availableColumns(): array
    {
        return array_values(array_unique([
            ...self::PROFILE_COLUMNS,
            ...array_slice(self::DEFAULT_COLUMNS, 4),
            ...RatioCatalog::screenable(),
            'last_ex_dividend_date',
        ]));
    }

    /** @var list<string> */
    public array $columns = self::DEFAULT_COLUMNS;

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
        $this->normalizeColumns();
        $this->validateFilters();
    }

    public function updatedFilters(): void
    {
        $this->resetPage();
        $this->normalize();
        $this->validateFilters();
    }

    public function updatedColumns(): void
    {
        $this->normalizeColumns();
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
        if (! in_array($column, StockScreen::sortable(), true)) {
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
        $this->reset('filters', 'search', 'sortBy', 'sortDirection', 'columns');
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
            'columns' => $this->columns,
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
        $this->columns = $screen->columns ?: self::DEFAULT_COLUMNS;
        $this->sortBy = (string) $screen->sort_by;
        $this->sortDirection = (string) $screen->sort_direction;
        $this->normalize();
        $this->normalizeColumns();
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
        $input = [];
        foreach ($this->filters as $key => $value) {
            $input[StockScreen::modernKey((string) $key)] = $value;
        }

        $clean = [];
        foreach (self::indicators() as $key) {
            foreach (['min', 'max'] as $bound) {
                $value = $input["{$key}_{$bound}"] ?? '';
                $clean["{$key}_{$bound}"] = is_scalar($value) ? trim((string) $value) : '';
            }
        }

        $sector = is_string($input['sector'] ?? null) ? trim($input['sector']) : '';
        $industry = is_string($input['industry'] ?? null) ? trim($input['industry']) : '';
        if ($industry !== '' && ! $this->industries($sector)->contains($industry)) {
            $industry = '';
        }

        $clean['sector'] = $sector;
        $clean['industry'] = $industry;
        $clean['lq45'] = in_array($input['lq45'] ?? null, [true, 1, '1'], true) ? '1' : '';
        $this->filters = $clean;

        $this->sortBy = StockScreen::modernKey($this->sortBy);
        if (! in_array($this->sortBy, StockScreen::sortable(), true)) {
            $this->sortBy = '';
        }
        if (! in_array($this->sortDirection, ['asc', 'desc'], true)) {
            $this->sortDirection = 'asc';
        }
    }

    /** Keeps only known columns, in picker order, with the ticker always first. */
    private function normalizeColumns(): void
    {
        $chosen = array_map('strval', array_filter($this->columns, 'is_scalar'));
        $columns = array_values(array_filter(self::availableColumns(), fn (string $column): bool => $column === 'ticker' || in_array($column, $chosen, true)));

        $this->columns = $columns;
    }

    /** @return Collection<int, string> */
    private function industries(?string $sector = null): Collection
    {
        return Stock::query()->active()
            ->whereNotNull('industry')->where('industry', '!=', '')
            ->when($sector !== null && $sector !== '', fn ($query) => $query->where('sector', $sector))
            ->distinct()->orderBy('industry')->pluck('industry');
    }

    /** @return array<string, mixed> */
    private function activeFilters(): array
    {
        $numeric = array_filter(
            $this->filters,
            fn ($value, $key) => ! in_array($key, ['sector', 'industry', 'lq45'], true) && $value !== '' && is_numeric($value),
            ARRAY_FILTER_USE_BOTH,
        );

        $active = array_map(fn ($value) => $value + 0, $numeric);

        foreach (['sector', 'industry'] as $field) {
            if ($this->filters[$field] !== '') {
                $active[$field] = $this->filters[$field];
            }
        }

        if ($this->filters['lq45'] === '1') {
            $active['lq45'] = 1;
        }

        return $active;
    }

    /** The label of a filter input, with its unit: "Market Cap (Rp T)". */
    public static function filterLabel(string $key): string
    {
        $unit = RatioCatalog::DEFINITIONS[$key]['unit'] ?? null;

        return RatioCatalog::label($key).($unit ? ' ('.__('ratios.units.'.$unit).')' : '');
    }

    private function validator(): \Illuminate\Validation\Validator
    {
        $rules = [];
        foreach (self::indicators() as $key) {
            $rules["filters.{$key}_min"] = ['nullable', 'numeric'];
            $rules["filters.{$key}_max"] = ['nullable', 'numeric'];
        }

        $validator = Validator::make(['filters' => $this->filters], $rules, [], $this->attributeLabels());

        $validator->after(function ($validator) {
            foreach (self::indicators() as $key) {
                $label = self::filterLabel($key);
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
        foreach (self::indicators() as $key) {
            $label = self::filterLabel($key);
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

        $stocks = StockScreen::query($filters, $this->search, $this->sortBy ?: null, $this->sortDirection)
            ->with('ratios')
            ->paginate(self::PER_PAGE);

        return view('livewire.screener', [
            'stocks' => $stocks,
            'savedScreens' => Auth::check() ? Auth::user()->savedScreens()->orderBy('name')->get() : collect(),
            'sectors' => Stock::query()->active()->whereNotNull('sector')->where('sector', '!=', '')->distinct()->orderBy('sector')->pluck('sector'),
            'industries' => $this->industries($this->filters['sector'] ?? null),
        ])->layout('components.layouts.app', [
            'title' => __('screener.title'),
            'breadcrumbs' => [__('nav.groups.main'), __('screener.title')],
        ]);
    }
}
