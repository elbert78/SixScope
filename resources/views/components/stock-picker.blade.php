{{-- Ticker search for a form; pairs with the PicksStock trait. Usage: <x-stock-picker :results="$this->stockResults" :error="$errors->first('form.stock_id')" /> --}}
@props(['results', 'error' => null])

<div class="relative">
    <label class="label" for="stock-picker">{{ __('common.stock') }}</label>
    <input
        id="stock-picker"
        type="search"
        wire:model.live.debounce.200ms="stockQuery"
        placeholder="{{ __('common.search_placeholder') }}"
        autocomplete="off"
        class="input"
        data-stock-picker
    >
    @if ($results->isNotEmpty())
        <div class="dropdown absolute right-0 left-0 z-30 mt-1">
            @foreach ($results as $result)
                <button type="button" wire:click="pickStock({{ $result->id }})" wire:key="pick-{{ $result->id }}" class="dropdown-item items-baseline">
                    <span class="font-semibold">{{ $result->ticker }}</span>
                    <span class="truncate text-muted">{{ $result->name }}</span>
                </button>
            @endforeach
        </div>
    @endif
    @if ($error)
        <p class="mt-1.5 text-xs text-negative" role="alert">{{ $error }}</p>
    @endif
</div>
