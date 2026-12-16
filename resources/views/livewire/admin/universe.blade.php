@use('App\Support\Format')
<div>
    <x-page-heading :title="__('admin.universe_title')" :subtitle="__('admin.universe_intro')" />

    <div class="space-y-5">
        <x-admin-tabs />

        @if ($message)
            <div class="alert-success" role="status"><x-icon name="check-circle" class="size-5 shrink-0" />{{ $message }}</div>
        @endif
        @if ($error)
            <div class="alert-error" role="alert"><x-icon name="exclamation-circle" class="size-5 shrink-0" />{{ $error }}</div>
        @endif

        <x-card data-card="universe-add">
            <div class="flex items-start gap-6">
                <div class="flex min-w-0 flex-1 items-start gap-3">
                    <x-icon-tile icon="plus" color="green" size="lg" />
                    <div class="min-w-0">
                        <h2 class="panel-title">{{ __('admin.universe_add_title') }}</h2>
                        <p class="panel-subtitle">{{ __('admin.universe_add_hint') }}</p>
                    </div>
                </div>
                <form wire:submit="add" class="flex shrink-0 items-start gap-3">
                    <div class="w-64">
                        <label for="ticker" class="label">{{ __('admin.universe_ticker') }}</label>
                        <input id="ticker" type="text" wire:model="ticker" @class(['input font-semibold tracking-wide uppercase', '!border-negative' => $errors->has('ticker')]) maxlength="20" placeholder="BBCA" autocomplete="off" required @error('ticker') aria-invalid="true" aria-describedby="ticker-error" @enderror>
                        @error('ticker')<p id="ticker-error" class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="shrink-0 pt-[26px]">
                        <button type="submit" class="btn" wire:loading.attr="disabled" wire:target="add">
                            <x-icon name="plus" class="size-4" wire:loading.remove wire:target="add" />
                            <x-icon name="arrow-path" class="size-4 animate-spin" wire:loading wire:target="add" />
                            {{ __('admin.universe_add') }}
                        </button>
                    </div>
                </form>
            </div>
        </x-card>

        <x-card flush :title="__('admin.universe_added_title')" :subtitle="__('admin.universe_added_hint')" data-list="added">
            <x-slot:actions>
                <span class="chip tabular-nums" data-count>{{ Format::number((float) $added->total()) }}</span>
            </x-slot:actions>
            @if ($added->isEmpty())
                <div class="border-t border-line">
                    <x-empty-state compact embedded>{{ __('admin.universe_none_added') }}</x-empty-state>
                </div>
            @else
                <table class="w-full">
                    <thead>
                        <tr class="table-head border-t">
                            <th class="px-5 font-medium">{{ __('watchlist.columns.ticker') }}</th>
                            <th class="px-4 font-medium">{{ __('watchlist.columns.name') }}</th>
                            <th class="px-4 font-medium">{{ __('admin.universe_added_by') }}</th>
                            <th class="px-5 text-right font-medium">{{ __('admin.created') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($added as $stock)
                            <tr wire:key="added-{{ $stock->id }}" class="table-row">
                                <td class="w-40 px-5">
                                    <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="font-semibold text-accent hover:underline">{{ $stock->ticker }}</a>
                                </td>
                                <td class="px-4 text-muted"><span class="block max-w-96 truncate">{{ $stock->name }}</span></td>
                                <td class="px-4 whitespace-nowrap text-muted">{{ $stock->addedBy?->name ?? Format::NA }}</td>
                                <td class="cell-num px-5 text-muted">{{ Format::date($stock->created_at) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($added->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $added->links('pagination.compact') }}</div>
                @endif
            @endif
        </x-card>

        <x-card flush :title="__('admin.universe_inactive_title')" :subtitle="__('admin.universe_inactive_hint')" data-list="inactive">
            <x-slot:actions>
                <span class="chip tabular-nums" data-count>{{ Format::number((float) $inactive->total()) }}</span>
            </x-slot:actions>
            @if ($inactive->isEmpty())
                <div class="border-t border-line">
                    <x-empty-state compact embedded>{{ __('admin.universe_none_inactive') }}</x-empty-state>
                </div>
            @else
                <table class="w-full">
                    <thead>
                        <tr class="table-head border-t">
                            <th class="px-5 font-medium">{{ __('watchlist.columns.ticker') }}</th>
                            <th class="px-4 font-medium">{{ __('watchlist.columns.name') }}</th>
                            <th class="px-4 font-medium">{{ __('admin.status') }}</th>
                            <th class="px-5 text-right font-medium">{{ __('admin.universe_last_price') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($inactive as $stock)
                            <tr wire:key="inactive-{{ $stock->id }}" class="table-row">
                                <td class="w-40 px-5">
                                    <a href="{{ route('stocks.show', $stock) }}" wire:navigate class="font-semibold text-accent hover:underline">{{ $stock->ticker }}</a>
                                </td>
                                <td class="px-4 text-muted"><span class="block max-w-96 truncate">{{ $stock->name }}</span></td>
                                <td class="px-4"><x-badge tone="warning">{{ __('stock.inactive') }}</x-badge></td>
                                <td class="cell-num px-5"><span class="text-primary">{{ Format::rupiah($stock->price) }}</span> <x-as-of :at="$stock->as_of" class="ml-1" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($inactive->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $inactive->links('pagination.compact') }}</div>
                @endif
            @endif
        </x-card>
    </div>
</div>
