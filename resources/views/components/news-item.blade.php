{{-- One news headline (NEWS-2, NEWS-6): links out to the original article, source, relative and absolute time, tagged tickers. `compact` hides the snippet and the source tile. --}}
@props(['item', 'compact' => false])
@use('App\Support\Format')

<article {{ $attributes->class('flex gap-3 py-4') }} data-news-item="{{ $item->id }}">
    @unless ($compact)
        <span class="icon-tile icon-tile-neutral mt-0.5 text-muted" aria-hidden="true">{{ \Illuminate\Support\Str::substr($item->sourceName(), 0, 2) }}</span>
    @endunless
    <div class="min-w-0 flex-1">
        <a href="{{ $item->url }}" target="_blank" rel="noopener" class="group inline text-base leading-6 font-medium text-primary hover:text-accent" data-news-headline>{{ $item->headline }}<x-icon name="external-link" class="ml-1 inline size-3.5 align-[-1px] text-subtle group-hover:text-accent" /></a>
        @unless ($compact || blank($item->snippet))
            <p class="mt-1 line-clamp-2 text-[13px] leading-5 text-muted">{{ $item->snippet }}</p>
        @endunless
        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-subtle">
            <span class="font-medium text-muted" data-news-source>{{ $item->sourceName() }}</span>
            <span aria-hidden="true">·</span>
            <time class="tabular-nums" datetime="{{ $item->published_at->toIso8601String() }}" title="{{ Format::date($item->published_at->setTimezone('Asia/Jakarta')).' '.Format::time($item->published_at) }}">
                {{ $item->published_at->diffForHumans() }} · {{ Format::date($item->published_at->setTimezone('Asia/Jakarta')) }} {{ Format::time($item->published_at) }}
            </time>
            @if ($item->is_listing_event)
                <x-badge tone="warning" data-badge="listing-event">{{ __('news.listing_event') }}</x-badge>
            @endif
            @foreach ($item->stocks as $stock)
                <a href="{{ route('stocks.show', $stock) }}" wire:navigate data-news-ticker="{{ $stock->ticker }}" class="focus-ring rounded-chip">
                    <x-badge tone="accent" class="font-semibold hover:bg-accent/20">{{ $stock->ticker }}</x-badge>
                </a>
            @endforeach
        </div>
    </div>
</article>
