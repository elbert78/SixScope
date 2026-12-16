@use('App\Enums\SyncStatus')
@use('App\Support\Format')
@php
    /** A source is failing when its latest attempt failed after (or without) a success. */
    $health = function ($succeededAt, $failedAt): array {
        if ($failedAt !== null && ($succeededAt === null || $failedAt->greaterThan($succeededAt))) {
            return ['negative', __('admin.health_failing')];
        }

        return $succeededAt === null ? ['muted', __('admin.sync_never')] : ['positive', __('admin.health_ok')];
    };
    [$marketTone, $marketHealth] = $health($market['refreshed_at'], $market['failed_at']);
    [$yahooTone, $yahooHealth] = $health($yahoo['last_success_at'], $yahoo['last_error_at']);
@endphp
<div wire:poll.15s>
    <x-page-heading :title="__('admin.sync_title')" :subtitle="__('admin.sync_intro')" />

    <div class="space-y-5">
        <x-admin-tabs />

        @if ($message)
            <div class="alert-success" role="status"><x-icon name="check-circle" class="size-5 shrink-0" />{{ $message }}</div>
        @endif

        <div class="grid grid-cols-2 items-stretch gap-5">
            <x-card data-market-data>
                <div class="panel-header">
                    <div class="flex min-w-0 items-start gap-3">
                        <x-icon-tile icon="signal" color="green" size="lg" />
                        <div class="min-w-0">
                            <h2 class="panel-title">{{ __('admin.market_title') }}</h2>
                            <p class="panel-subtitle">{{ __('admin.market_hint', ['seconds' => config('stockdata.tradingview.ttl_seconds')]) }}</p>
                        </div>
                    </div>
                    <x-badge :tone="$marketTone" :dot="$marketTone !== 'muted'" class="shrink-0" data-health>{{ $marketHealth }}</x-badge>
                </div>
                <dl class="grid grid-cols-3 divide-x divide-line rounded-control border border-line bg-navy-950/40">
                    <div class="px-4 py-3">
                        <dt class="text-xs text-subtle">{{ __('admin.market_refreshed') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-primary tabular-nums" data-market-refreshed>{{ $market['refreshed_at'] ? Format::asOf($market['refreshed_at']) : __('admin.sync_never') }}</dd>
                    </div>
                    <div class="px-4 py-3">
                        <dt class="text-xs text-subtle">{{ __('admin.market_rows') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-primary tabular-nums" data-market-rows>{{ $market['refreshed_at'] ? Format::number((float) $market['rows']) : Format::NA }}</dd>
                    </div>
                    <div class="px-4 py-3">
                        <dt class="text-xs text-subtle">{{ __('admin.market_failed') }}</dt>
                        <dd @class(['mt-1 text-sm font-medium tabular-nums', 'text-negative' => $market['failed_at'], 'text-muted' => ! $market['failed_at']])>{{ $market['failed_at'] ? Format::asOf($market['failed_at']) : Format::NA }}</dd>
                    </div>
                </dl>
                @if (filled($market['error']))
                    <p class="alert-error mt-3 break-words" data-market-error><x-icon name="exclamation-circle" class="size-5 shrink-0" /><span class="min-w-0">{{ __('admin.market_error') }}: {{ $market['error'] }}</span></p>
                @endif
                <div class="mt-4">
                    <button type="button" wire:click="refreshMarketData" wire:loading.attr="disabled" wire:target="refreshMarketData" class="btn-secondary btn-sm">
                        <x-icon name="arrow-path" class="size-4" wire:loading.class="animate-spin" wire:target="refreshMarketData" />{{ __('admin.market_refresh_now') }}
                    </button>
                </div>
            </x-card>

            <x-card data-yahoo-status>
                <div class="panel-header">
                    <div class="flex min-w-0 items-start gap-3">
                        <x-icon-tile icon="chart-bar" color="purple" size="lg" />
                        <div class="min-w-0">
                            <h2 class="panel-title">{{ __('admin.yahoo_title') }}</h2>
                            <p class="panel-subtitle">{{ __('admin.yahoo_hint') }}</p>
                        </div>
                    </div>
                    <x-badge :tone="$yahooTone" :dot="$yahooTone !== 'muted'" class="shrink-0" data-health>{{ $yahooHealth }}</x-badge>
                </div>
                <dl class="grid grid-cols-2 divide-x divide-line rounded-control border border-line bg-navy-950/40">
                    <div class="px-4 py-3">
                        <dt class="text-xs text-subtle">{{ __('admin.yahoo_last_success') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-primary tabular-nums" data-yahoo-success>{{ $yahoo['last_success_at'] ? Format::asOf($yahoo['last_success_at']) : __('admin.sync_never') }}</dd>
                    </div>
                    <div class="px-4 py-3">
                        <dt class="text-xs text-subtle">{{ __('admin.yahoo_last_error_at') }}</dt>
                        <dd @class(['mt-1 text-sm font-medium tabular-nums', 'text-negative' => $yahoo['last_error_at'], 'text-muted' => ! $yahoo['last_error_at']]) data-yahoo-failed>{{ $yahoo['last_error_at'] ? Format::asOf($yahoo['last_error_at']) : Format::NA }}</dd>
                    </div>
                </dl>
                @if (filled($yahoo['last_error']))
                    <p class="alert-error mt-3 break-words" data-yahoo-error><x-icon name="exclamation-circle" class="size-5 shrink-0" /><span class="min-w-0">{{ __('admin.yahoo_error') }}: {{ $yahoo['last_error'] }}</span></p>
                @endif
            </x-card>
        </div>

        <x-card flush :title="__('admin.sync_jobs_title')" :subtitle="__('admin.sync_jobs_hint')" class="overflow-x-auto" data-card="sync-jobs">
            <table class="w-full">
                <thead>
                    <tr class="table-head border-t">
                        <th class="px-5 font-medium">{{ __('admin.sync_job') }}</th>
                        <th class="px-4 font-medium">{{ __('admin.sync_started') }}</th>
                        <th class="px-4 font-medium">{{ __('admin.sync_finished') }}</th>
                        <th class="px-4 font-medium">{{ __('admin.status') }}</th>
                        <th class="px-4 text-right font-medium">{{ __('admin.sync_rows') }}</th>
                        <th class="px-4 font-medium">{{ __('admin.sync_error') }}</th>
                        <th class="px-5"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $run = $row['run'];
                            $job = $row['job'];
                            $tone = match ($run?->status) {
                                SyncStatus::Succeeded => 'positive',
                                SyncStatus::Failed => 'negative',
                                SyncStatus::Running => 'warning',
                                default => 'muted',
                            };
                        @endphp
                        <tr wire:key="sync-{{ $job->value }}" data-sync-job="{{ $job->value }}" class="table-row h-14 align-middle">
                            <td class="px-5 py-2.5">
                                <div class="font-semibold text-primary">{{ __('admin.sync_jobs.'.$job->value) }}</div>
                                <code class="text-xs text-subtle">{{ $job->value }}</code>
                            </td>
                            <td class="px-4 whitespace-nowrap text-muted tabular-nums">{{ $run ? Format::asOf($run->started_at) : Format::NA }}</td>
                            <td class="px-4 whitespace-nowrap text-muted tabular-nums">{{ $run?->finished_at ? Format::asOf($run->finished_at) : Format::NA }}</td>
                            <td class="px-4">
                                <x-badge :tone="$tone" :dot="$run?->status === SyncStatus::Running" data-status>{{ $run ? __('admin.sync_status.'.$run->status->value) : __('admin.sync_never') }}</x-badge>
                            </td>
                            <td class="cell-num px-4 text-primary">{{ $run ? Format::number((float) $run->rows_changed) : Format::NA }}</td>
                            <td class="max-w-xs px-4 py-2.5" data-sync-error>
                                @if (filled($run?->error))
                                    <details>
                                        <summary class="flex cursor-pointer list-none items-start gap-1.5 text-negative">
                                            <x-icon name="chevron-right" class="mt-0.5 size-3.5 shrink-0 transition [details[open]_&]:rotate-90" />
                                            <span class="line-clamp-2 break-words">{{ \Illuminate\Support\Str::limit($run->error, 160) }}</span>
                                        </summary>
                                        <p class="mt-2 rounded-lg border border-line bg-navy-950/60 p-2.5 font-mono text-xs break-words whitespace-pre-wrap text-muted">{{ $run->error }}</p>
                                    </details>
                                @else
                                    <span class="text-subtle">—</span>
                                @endif
                            </td>
                            <td class="px-5 text-right">
                                <button type="button" wire:click="runNow('{{ $job->value }}')" wire:loading.attr="disabled" class="btn-secondary btn-sm"><x-icon name="bolt" class="size-4" />{{ __('admin.sync_run_now') }}</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-card>
    </div>
</div>
