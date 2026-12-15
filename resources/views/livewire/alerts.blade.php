@use('App\Enums\AlertStatus')
@use('App\Enums\AlertType')
@use('App\Support\Format')
<div class="space-y-6">
    @if ($flash)
        <div class="alert-success" role="status" data-message>{{ $flash }}</div>
    @endif

    <div class="flex items-center justify-between gap-4">
        <p class="text-sm text-muted">{{ __('alerts.intro') }}</p>
        <button type="button" wire:click="startCreate" class="btn shrink-0" data-new-alert>{{ __('alerts.new') }}</button>
    </div>

    @if ($formOpen)
        <x-card :title="$editingId ? __('alerts.edit') : __('alerts.new')" data-alert-form>
            <form wire:submit="save" class="grid grid-cols-4 items-start gap-4">
                <x-stock-picker :results="$stockResults" :error="$errors->first('form.stock_id')" />
                <div>
                    <label class="label" for="alert-type">{{ __('alerts.columns.type') }}</label>
                    <select id="alert-type" wire:model.live="form.type" class="input">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}">{{ __('alerts.types.'.$type->value) }}</option>
                        @endforeach
                    </select>
                    @error('form.type') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                </div>
                @if ($form['type'] !== AlertType::News->value)
                    <div>
                        <label class="label" for="alert-threshold">{{ __('alerts.columns.threshold') }}</label>
                        <input id="alert-threshold" type="text" inputmode="decimal" wire:model="form.threshold" class="input">
                        <p class="mt-1 text-xs text-subtle" data-threshold-hint>{{ __('alerts.hints.'.$form['type']) }}</p>
                        @error('form.threshold') <p class="mt-1 text-xs text-negative">{{ $message }}</p> @enderror
                    </div>
                @else
                    <p class="self-end pb-2 text-xs text-subtle" data-threshold-hint>{{ __('alerts.hints.news') }}</p>
                @endif
                <div class="flex items-end gap-3 self-end">
                    <button type="submit" class="btn">{{ __('common.save') }}</button>
                    <button type="button" wire:click="cancel" class="btn-secondary">{{ __('common.cancel') }}</button>
                </div>
            </form>
        </x-card>
    @endif

    @if ($alerts->isEmpty())
        <x-empty-state data-empty-alerts>{{ __('alerts.empty') }}</x-empty-state>
    @else
        <x-card flush class="overflow-x-auto" data-card="alerts">
            <table class="w-full text-sm">
                <thead class="table-head">
                    <tr>
                        <th class="px-5 py-3">{{ __('alerts.columns.ticker') }}</th>
                        <th class="px-5 py-3">{{ __('alerts.columns.type') }}</th>
                        <th class="px-5 py-3 text-right">{{ __('alerts.columns.threshold') }}</th>
                        <th class="px-5 py-3">{{ __('alerts.columns.status') }}</th>
                        <th class="px-5 py-3">{{ __('alerts.columns.last_fired') }}</th>
                        <th class="px-5 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-navy-700">
                    @foreach ($alerts as $alert)
                        @php
                            $threshold = $alert->threshold === null ? null : (float) $alert->threshold;
                            $tone = match ($alert->status) {
                                AlertStatus::Armed => 'positive',
                                AlertStatus::Triggered => 'warning',
                                AlertStatus::Disarmed => 'muted',
                            };
                        @endphp
                        <tr wire:key="alert-{{ $alert->id }}" class="hover:bg-navy-800/60" data-alert="{{ $alert->id }}">
                            <td class="px-5 py-3 font-semibold"><a href="{{ route('stocks.show', $alert->stock) }}" wire:navigate class="text-accent hover:underline">{{ $alert->stock->ticker }}</a></td>
                            <td class="px-5 py-3">{{ __('alerts.types.'.$alert->type->value) }}</td>
                            <td class="px-5 py-3 text-right">
                                {{ match ($alert->type) {
                                    AlertType::PriceAbove, AlertType::PriceBelow => Format::rupiah($threshold),
                                    AlertType::DailyMove => Format::percent($threshold),
                                    AlertType::VolumeSpike => Format::multiple($threshold),
                                    AlertType::ExDividendSoon => __('alerts.days', ['days' => Format::number($threshold)]),
                                    AlertType::News => '—',
                                } }}
                            </td>
                            <td class="px-5 py-3"><x-badge :tone="$tone">{{ __('alerts.status.'.$alert->status->value) }}</x-badge></td>
                            <td class="whitespace-nowrap px-5 py-3 text-muted">{{ Format::asOf($alert->last_triggered_at) ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                @if ($alert->status === AlertStatus::Armed)
                                    <button type="button" wire:click="disarm({{ $alert->id }})" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('alerts.disarm') }}</button>
                                @else
                                    <button type="button" wire:click="rearm({{ $alert->id }})" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('alerts.rearm') }}</button>
                                @endif
                                <button type="button" wire:click="edit({{ $alert->id }})" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('common.edit') }}</button>
                                <button type="button" wire:click="delete({{ $alert->id }})" wire:confirm="{{ __('alerts.delete_confirm') }}" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('common.delete') }}</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    @endif

    <x-card flush :title="__('alerts.history')" data-card="history">
        <div class="flex items-center justify-between px-5 pb-3">
            <span class="text-xs text-muted">{{ __('alerts.unread', ['count' => Format::number((float) $unreadCount)]) }}</span>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllRead" class="btn-secondary !px-3 !py-1 !text-xs" data-mark-all-read>{{ __('alerts.mark_all_read') }}</button>
            @endif
        </div>

        @forelse ($notifications as $notification)
            <div wire:key="notification-{{ $notification->id }}" @class(['flex items-start justify-between gap-4 border-t border-navy-700 px-5 py-3 text-sm', 'bg-navy-800/60' => $notification->read_at === null]) data-notification="{{ $notification->id }}" data-read="{{ $notification->read_at ? 'true' : 'false' }}">
                <div>
                    <x-notification-line :data="$notification->data" />
                    <div class="mt-1 text-xs text-subtle">{{ Format::asOf($notification->created_at) }}</div>
                </div>
                @if ($notification->read_at === null)
                    <button type="button" wire:click="markRead('{{ $notification->id }}')" class="shrink-0 text-xs font-medium text-accent hover:underline">{{ __('alerts.mark_read') }}</button>
                @endif
            </div>
        @empty
            <p class="border-t border-navy-700 px-5 py-6 text-center text-sm text-muted">{{ __('alerts.no_notifications') }}</p>
        @endforelse
    </x-card>
</div>
