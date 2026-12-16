{{-- News tab (STK-10): items tagged with this stock, newest first. --}}
@if ($news->isEmpty())
    <x-empty-state icon="newspaper" :title="__('stock.news.empty_title')" data-empty-news>{{ __('stock.news.empty', ['ticker' => $stock->ticker]) }}</x-empty-state>
@else
    <x-card :title="__('stock.news.title', ['ticker' => $stock->ticker])" :subtitle="__('stock.news.subtitle')" data-news-list>
        <div class="-mt-2 divide-y divide-line">
            @foreach ($news as $item)
                <x-news-item :item="$item" wire:key="stock-news-{{ $item->id }}" />
            @endforeach
        </div>
    </x-card>

    {{ $news->links('pagination.compact') }}
@endif
