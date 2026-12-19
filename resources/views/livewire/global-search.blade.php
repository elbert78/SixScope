{{--
    Global stock search (NAV-3), shown under the brand in the sidebar. Results may extend past the sidebar (320px).
    Combobox keyboard: Down/Up move through results (aria-activedescendant; from nothing selected Down picks the first, Up the
    last), Enter opens the active result, Escape closes the list. The list closes when focus leaves the component, and the
    selection resets whenever the results change.
--}}
<div
    class="relative"
    x-data="{
        open: true,
        active: -1,
        options() { return Array.from(this.$refs.list?.querySelectorAll('[role=option]') ?? []); },
        move(step) {
            const options = this.options();
            if (options.length === 0) { return; }
            this.open = true;
            // Nothing selected (or a stale index): Down picks the first result, Up the last.
            this.active = this.active < 0 || this.active >= options.length
                ? (step > 0 ? 0 : options.length - 1)
                : (this.active + step + options.length) % options.length;
            options[this.active].scrollIntoView({ block: 'nearest' });
        },
        choose() {
            const option = this.options()[this.active];
            if (option) { option.click(); }
        },
        activeId() { return this.open && this.active >= 0 ? this.options()[this.active]?.id ?? null : null; },
    }"
    @click.outside="open = false"
    @focusout="if (! $el.contains($event.relatedTarget)) { open = false; active = -1; }"
    data-global-search
>
    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-subtle" />
    <input
        type="search"
        role="combobox"
        aria-autocomplete="list"
        aria-controls="global-search-results"
        :aria-expanded="(open && @js(trim($query) !== '')).toString()"
        :aria-activedescendant="activeId()"
        wire:model.live.debounce.200ms="query"
        @input="active = -1; open = true"
        @focus="open = true"
        @keydown.down.prevent="move(1)"
        @keydown.up.prevent="move(-1)"
        @keydown.enter="if (active >= 0) { $event.preventDefault(); choose(); }"
        @keydown.escape="if (open && @js(trim($query) !== '')) { $event.stopPropagation(); open = false; active = -1; }"
        placeholder="{{ __('common.search_placeholder') }}"
        autocomplete="off"
        aria-label="{{ __('common.search_label') }}"
        class="input !h-[38px] !bg-navy-900 !pl-9 !text-[13px]"
    >

    @if (trim($query) !== '')
        <div x-show="open" x-ref="list" x-init="active = -1" wire:key="search-results-{{ md5($query.'|'.$results->pluck('id')->implode(',')) }}" id="global-search-results" class="dropdown absolute top-full left-0 z-50 mt-2 w-80 max-w-[calc(100vw-2rem)]" role="listbox" aria-label="{{ __('common.search_results') }}">
            @forelse ($results as $result)
                <a
                    href="{{ route('stocks.show', $result) }}"
                    wire:navigate
                    wire:key="search-{{ $result->id }}"
                    id="global-search-option-{{ $loop->index }}"
                    role="option"
                    :aria-selected="(active === {{ $loop->index }}).toString()"
                    :class="active === {{ $loop->index }} && 'bg-hover shadow-[inset_2px_0_0_var(--color-accent)]'"
                    @mouseenter="active = {{ $loop->index }}"
                    tabindex="-1"
                    class="dropdown-item gap-3"
                >
                    <x-icon-tile :ticker="$result->ticker" />
                    <span class="min-w-0">
                        <span class="block font-semibold leading-tight">{{ $result->ticker }}</span>
                        <span class="block truncate text-xs leading-tight text-muted">{{ $result->name }}</span>
                    </span>
                </a>
            @empty
                <p class="px-3 py-2 text-sm text-muted" role="status">{{ __('common.no_matching_stocks') }}</p>
            @endforelse
        </div>
    @endif
</div>
