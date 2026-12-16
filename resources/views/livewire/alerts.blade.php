@use('App\Enums\AlertStatus')
@use('App\Enums\AlertType')
@use('App\Support\Format')
<div>
    <x-page-heading :title="__('nav.items.alerts')" :chip="$alerts->isEmpty() ? null : trans_choice('alerts.rule_count', $alerts->count(), ['count' => Format::number((float) $alerts->count())])" :subtitle="__('alerts.intro')">
        <x-slot:actions>
            <button type="button" wire:click="startCreate" class="btn" data-new-alert><x-icon name="plus" class="size-4" />{{ __('alerts.new') }}</button>
        </x-slot:actions>
    </x-page-heading>

    <div class="space-y-5">
        @if ($flash)
            <div class="alert-success" role="status" data-message><x-icon name="check-circle" class="size-5 shrink-0" />{{ $flash }}</div>
        @endif

        @if ($formOpen)
            <x-card :title="$editingId ? __('alerts.edit') : __('alerts.new')" :subtitle="__('alerts.form_subtitle')" data-alert-form>
                <form wire:submit="save" class="grid grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_auto] items-start gap-4">
                    <x-stock-picker :results="$stockResults" :error="$errors->first('form.stock_id')" />
                    <div>
                        <label class="label" for="alert-type">{{ __('alerts.columns.type') }}</label>
                        <select id="alert-type" wire:model.live="form.type" class="input">
                            @foreach ($types as $type)
                                <option value="{{ $type->value }}">{{ __('alerts.types.'.$type->value) }}</option>
                            @endforeach
                        </select>
                        @error('form.type') <p class="mt-1.5 text-xs text-negative" role="alert">{{ $message }}</p> @enderror
                    </div>
                    @if ($form['type'] !== AlertType::News->value)
                        <div>
                            <label class="label" for="alert-threshold">{{ __('alerts.columns.threshold') }}</label>
                            <input id="alert-threshold" type="text" inputmode="decimal" wire:model="form.threshold" class="input tabular-nums">
                            <p class="mt-1.5 text-xs leading-[18px] text-subtle" data-threshold-hint>{{ __('alerts.hints.'.$form['type']) }}</p>
                            @error('form.threshold') <p class="mt-1 text-xs text-negative" role="alert">{{ $message }}</p> @enderror
                        </div>
                    @else
                        <div>
                            <span class="label">{{ __('alerts.columns.threshold') }}</span>
                            <p class="flex h-10 items-center rounded-control border border-dashed border-line-strong px-3 text-xs text-subtle" data-threshold-hint>{{ __('alerts.hints.news') }}</p>
                        </div>
                    @endif
                    <div class="flex items-center gap-2 pt-[26px]">
                        <button type="submit" class="btn">{{ __('common.save') }}</button>
                        <button type="button" wire:click="cancel" class="btn-secondary">{{ __('common.cancel') }}</button>
                    </div>
                </form>
            </x-card>
        @endif

        <x-card flush :title="__('alerts.rules_title')" data-card="alerts">
            {{-- When each kind of rule is evaluated (ALT-2): quote rules on every market data refresh, news rules on every news sync. --}}
            <dl class="grid grid-cols-2 gap-px border-t border-line bg-line text-[13px]" data-alert-timing>
                <div class="flex items-start gap-3 bg-navy-900 px-5 py-3">
                    <x-icon-tile icon="trending-up" color="green" />
                    <div>
                        <dt class="font-medium text-primary">{{ __('alerts.timing.quotes_title') }}</dt>
                        <dd class="mt-0.5 text-muted">{{ __('alerts.timing.quotes', ['minutes' => max(1, intdiv((int) config('stockdata.tradingview.ttl_seconds', 120), 60))]) }}</dd>
                    </div>
                </div>
                <div class="flex items-start gap-3 bg-navy-900 px-5 py-3">
                    <x-icon-tile icon="newspaper" color="blue" />
                    <div>
                        <dt class="font-medium text-primary">{{ __('alerts.timing.news_title') }}</dt>
                        <dd class="mt-0.5 text-muted">{{ __('alerts.timing.news') }}</dd>
                    </div>
                </div>
            </dl>
            @if ($alerts->isEmpty())
                <div class="border-t border-line">
                    <x-empty-state embedded icon="bell" :title="__('alerts.empty_title')" data-empty-alerts>
                        {{ __('alerts.empty') }}
                    </x-empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="table-head border-t">
                                <th class="px-5 font-medium">{{ __('alerts.columns.ticker') }}</th>
                                <th class="px-4 font-medium">{{ __('alerts.columns.type') }}</th>
                                <th class="px-4 text-right font-medium">{{ __('alerts.columns.threshold') }}</th>
                                <th class="px-4 font-medium">{{ __('alerts.columns.status') }}</th>
                                <th class="px-4 font-medium">{{ __('alerts.columns.last_fired') }}</th>
                                <th class="px-5"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($alerts as $alert)
                                @php
                                    $threshold = $alert->threshold === null ? null : (float) $alert->threshold;
                                    $tone = match ($alert->status) {
                                        AlertStatus::Armed => 'positive',
                                        AlertStatus::Triggered => 'warning',
                                        AlertStatus::Disarmed => 'muted',
                                    };
                                @endphp
                                <tr wire:key="alert-{{ $alert->id }}" class="table-row h-14" data-alert="{{ $alert->id }}">
                                    <td class="px-5">
                                        <a href="{{ route('stocks.show', $alert->stock) }}" wire:navigate class="text-sm font-semibold text-accent hover:underline">{{ $alert->stock->ticker }}</a>
                                        <p class="max-w-56 truncate text-xs text-subtle">{{ $alert->stock->name }}</p>
                                    </td>
                                    <td class="px-4">
                                        @if ($alert->type === AlertType::News)
                                            <span class="inline-flex items-center gap-1.5 text-chart-blue"><x-icon name="newspaper" class="size-4" />{{ __('alerts.types.news') }}</span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 text-muted"><x-icon name="trending-up" class="size-4 text-subtle" />{{ __('alerts.types.'.$alert->type->value) }}</span>
                                        @endif
                                    </td>
                                    <td class="cell-num px-4 font-medium text-primary">
                                        {{ match ($alert->type) {
                                            AlertType::PriceAbove, AlertType::PriceBelow => Format::rupiah($threshold),
                                            AlertType::DailyMove => Format::percent($threshold),
                                            AlertType::VolumeSpike => Format::multiple($threshold),
                                            AlertType::ExDividendSoon => __('alerts.days', ['days' => Format::number($threshold)]),
                                            AlertType::News => '—',
                                        } }}
                                    </td>
                                    <td class="px-4"><x-badge :tone="$tone" :dot="$alert->status === AlertStatus::Armed">{{ __('alerts.status.'.$alert->status->value) }}</x-badge></td>
                                    <td class="px-4 whitespace-nowrap text-muted tabular-nums">{{ Format::asOf($alert->last_triggered_at) ?? '—' }}</td>
                                    <td class="px-5">
                                        <div class="flex items-center justify-end gap-1.5 whitespace-nowrap">
                                            @if ($alert->status === AlertStatus::Armed)
                                                <button type="button" wire:click="disarm({{ $alert->id }})" class="btn-secondary btn-sm">{{ __('alerts.disarm') }}</button>
                                            @else
                                                <button type="button" wire:click="rearm({{ $alert->id }})" class="btn-secondary btn-sm">{{ __('alerts.rearm') }}</button>
                                            @endif
                                            <button type="button" wire:click="edit({{ $alert->id }})" class="btn-ghost btn-sm" aria-label="{{ __('common.edit') }} {{ $alert->stock->ticker }}" title="{{ __('common.edit') }}"><x-icon name="pencil" class="size-4" /></button>
                                            <button type="button" wire:click="delete({{ $alert->id }})" wire:confirm="{{ __('alerts.delete_confirm') }}" class="btn-ghost btn-sm hover:text-negative" aria-label="{{ __('common.delete') }} {{ $alert->stock->ticker }}" title="{{ __('common.delete') }}"><x-icon name="trash" class="size-4" /></button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>

        <x-card flush :title="__('alerts.history')" :subtitle="__('alerts.unread', ['count' => Format::number((float) $unreadCount)])" data-card="history">
            <x-slot:actions>
                @if ($unreadCount > 0)
                    <button type="button" wire:click="markAllRead" class="btn-secondary btn-sm" data-mark-all-read><x-icon name="check" class="size-4" />{{ __('alerts.mark_all_read') }}</button>
                @endif
            </x-slot:actions>

            @forelse ($notifications as $notification)
                @php
                    $unread = $notification->read_at === null;
                    $isNews = ($notification->data['type'] ?? null) === AlertType::News->value;
                @endphp
                <div wire:key="notification-{{ $notification->id }}" @class(['flex items-center gap-3 border-t border-line px-5 py-3 text-sm', 'bg-accent/[0.03]' => $unread]) data-notification="{{ $notification->id }}" data-read="{{ $unread ? 'false' : 'true' }}">
                    <x-icon-tile :icon="$isNews ? 'newspaper' : 'trending-up'" :color="$isNews ? 'blue' : 'green'" @class(['opacity-60' => ! $unread]) />
                    <div class="min-w-0 flex-1">
                        @if ($isNews)
                            <x-badge tone="blue" class="mr-1.5 align-[1px]" data-news-alert>{{ __('alerts.types.news') }}</x-badge>
                        @endif
                        <x-notification-line :data="$notification->data" @class(['text-primary' => $unread, 'text-muted' => ! $unread]) />
                        <div class="mt-0.5 text-xs text-subtle tabular-nums">{{ Format::asOf($notification->created_at) }}</div>
                    </div>
                    @if ($unread)
                        <span class="text-accent" aria-hidden="true"><span class="glow-dot"></span></span>
                        <button type="button" wire:click="markRead('{{ $notification->id }}')" class="btn-ghost btn-sm shrink-0 text-accent hover:text-accent-hover">{{ __('alerts.mark_read') }}</button>
                    @endif
                </div>
            @empty
                <div class="border-t border-line">
                    <x-empty-state compact embedded>{{ __('alerts.no_notifications') }}</x-empty-state>
                </div>
            @endforelse
        </x-card>
    </div>
</div>
