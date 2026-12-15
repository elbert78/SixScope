@use('App\Support\Format')
<div class="space-y-6">
    <x-admin-tabs />

    <p class="text-sm text-muted">{{ __('admin.universe_intro') }}</p>

    @if ($message)
        <div class="alert-success" role="status">{{ $message }}</div>
    @endif
    @if ($error)
        <div class="alert-error" role="alert">{{ $error }}</div>
    @endif

    <x-card :title="__('admin.universe_add_title')">
        <form wire:submit="add" class="flex items-start gap-3">
            <div class="w-72">
                <label for="ticker" class="label">{{ __('admin.universe_ticker') }}</label>
                <input id="ticker" type="text" wire:model="ticker" class="input uppercase" maxlength="20" placeholder="BBCA" autocomplete="off" required>
                @error('ticker')<p class="mt-1 text-sm text-negative" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn mt-6" wire:loading.attr="disabled" wire:target="add">{{ __('admin.universe_add') }}</button>
        </form>
        <p class="mt-3 text-xs text-muted">{{ __('admin.universe_add_hint') }}</p>
    </x-card>

    <x-card :title="__('admin.universe_added_title')" data-list="added">
        @if ($added->isEmpty())
            <p class="text-sm text-muted">{{ __('admin.universe_none_added') }}</p>
        @else
            <table class="w-full text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="py-2 pr-4">{{ __('watchlist.columns.ticker') }}</th>
                        <th class="py-2 pr-4">{{ __('watchlist.columns.name') }}</th>
                        <th class="py-2 pr-4">{{ __('admin.universe_added_by') }}</th>
                        <th class="py-2">{{ __('admin.created') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($added as $stock)
                        <tr wire:key="added-{{ $stock->id }}">
                            <td class="py-2 pr-4 font-semibold"><a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-accent hover:underline">{{ $stock->ticker }}</a></td>
                            <td class="py-2 pr-4 text-muted">{{ $stock->name }}</td>
                            <td class="py-2 pr-4">{{ $stock->addedBy?->name ?? Format::NA }}</td>
                            <td class="py-2">{{ Format::date($stock->created_at) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-4">{{ $added->links('pagination.compact') }}</div>
        @endif
    </x-card>

    <x-card :title="__('admin.universe_inactive_title')" data-list="inactive">
        <p class="mb-3 text-sm text-muted">{{ __('admin.universe_inactive_hint') }}</p>
        @if ($inactive->isEmpty())
            <p class="text-sm text-muted">{{ __('admin.universe_none_inactive') }}</p>
        @else
            <table class="w-full text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="py-2 pr-4">{{ __('watchlist.columns.ticker') }}</th>
                        <th class="py-2 pr-4">{{ __('watchlist.columns.name') }}</th>
                        <th class="py-2">{{ __('admin.universe_last_price') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($inactive as $stock)
                        <tr wire:key="inactive-{{ $stock->id }}">
                            <td class="py-2 pr-4 font-semibold"><a href="{{ route('stocks.show', $stock) }}" wire:navigate class="text-accent hover:underline">{{ $stock->ticker }}</a> <x-badge tone="warning" class="ml-1">{{ __('stock.inactive') }}</x-badge></td>
                            <td class="py-2 pr-4 text-muted">{{ $stock->name }}</td>
                            <td class="py-2">{{ Format::rupiah($stock->price) }} <x-as-of :at="$stock->as_of" class="ml-1" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-4">{{ $inactive->links('pagination.compact') }}</div>
        @endif
    </x-card>
</div>
