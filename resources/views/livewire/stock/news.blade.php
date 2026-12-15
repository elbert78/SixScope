{{-- News tab (STK-10): items tagged with this stock, newest first. --}}
@if ($news->isEmpty())
    <x-empty-state data-empty-news>{{ __('stock.news.empty', ['ticker' => $stock->ticker]) }}</x-empty-state>
@else
    <x-card class="divide-y divide-navy-700 !py-2" data-news-list>
        @foreach ($news as $item)
            <x-news-item :item="$item" wire:key="stock-news-{{ $item->id }}" />
        @endforeach
    </x-card>

    {{ $news->links('pagination.compact') }}
@endif
