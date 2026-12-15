<div class="relative" x-data="{ open: true }" @click.outside="open = false" @keydown.escape="open = false">
    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-subtle" />
    <input
        type="search"
        wire:model.live.debounce.200ms="query"
        @focus="open = true"
        placeholder="{{ __('common.search_placeholder') }}"
        autocomplete="off"
        aria-label="{{ __('common.search_label') }}"
        class="input !rounded-full !bg-navy-900 !py-2.5 !pl-10"
    >

    @if (trim($query) !== '')
        <div x-show="open" class="absolute left-0 right-0 z-40 mt-2 overflow-hidden rounded-xl border border-navy-700 bg-navy-900 shadow-xl shadow-black/40">
            @forelse ($results as $result)
                <a href="{{ route('stocks.show', $result) }}" wire:navigate class="flex items-baseline gap-2 px-3 py-2 text-sm hover:bg-navy-800">
                    <span class="font-semibold">{{ $result->ticker }}</span>
                    <span class="truncate text-muted">{{ $result->name }}</span>
                </a>
            @empty
                <p class="px-3 py-2 text-sm text-muted">{{ __('common.no_matching_stocks') }}</p>
            @endforelse
        </div>
    @endif
</div>
