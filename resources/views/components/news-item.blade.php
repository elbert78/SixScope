{{-- One news headline (NEWS-2, NEWS-6): links out to the original article, source, relative and absolute time, tagged tickers. `compact` hides the snippet. --}}
@props(['item', 'compact' => false])
@use('App\Support\Format')

<article {{ $attributes->class('py-3') }} data-news-item="{{ $item->id }}">
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted">
        <span class="font-medium" data-news-source>{{ $item->sourceName() }}</span>
        <span aria-hidden="true">·</span>
        <time datetime="{{ $item->published_at->toIso8601String() }}" title="{{ Format::date($item->published_at->setTimezone('Asia/Jakarta')).' '.Format::time($item->published_at) }}">
            {{ $item->published_at->diffForHumans() }} · {{ Format::date($item->published_at->setTimezone('Asia/Jakarta')) }} {{ Format::time($item->published_at) }}
        </time>
        @if ($item->is_listing_event)
            <x-badge tone="warning" data-badge="listing-event">{{ __('news.listing_event') }}</x-badge>
        @endif
    </div>
    <a href="{{ $item->url }}" target="_blank" rel="noopener" class="mt-1 block font-medium text-white hover:text-accent hover:underline" data-news-headline>{{ $item->headline }}</a>
    @unless ($compact || blank($item->snippet))
        <p class="mt-1 text-sm text-muted">{{ $item->snippet }}</p>
    @endunless
    @if ($item->stocks->isNotEmpty())
        <div class="mt-2 flex flex-wrap gap-1.5">
            @foreach ($item->stocks as $stock)
                <a href="{{ route('stocks.show', $stock) }}" wire:navigate data-news-ticker="{{ $stock->ticker }}">
                    <x-badge tone="accent" class="hover:bg-accent/20">{{ $stock->ticker }}</x-badge>
                </a>
            @endforeach
        </div>
    @endif
</article>
