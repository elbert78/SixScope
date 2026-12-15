@php $label = \App\Livewire\Screener::filterLabel($key); @endphp
<fieldset wire:key="filter-{{ $key }}">
    <legend class="label">{{ $label }}</legend>
    <div class="flex items-center gap-2">
        <input type="text" inputmode="decimal" class="input" placeholder="{{ __('screener.min') }}" aria-label="{{ __('screener.minimum_indicator', ['indicator' => $label]) }}" wire:model.live.debounce.500ms="filters.{{ $key }}_min">
        <span class="text-subtle">&ndash;</span>
        <input type="text" inputmode="decimal" class="input" placeholder="{{ __('screener.max') }}" aria-label="{{ __('screener.maximum_indicator', ['indicator' => $label]) }}" wire:model.live.debounce.500ms="filters.{{ $key }}_max">
    </div>
    @error("filters.{$key}_min") <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
    @error("filters.{$key}_max") <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
</fieldset>
