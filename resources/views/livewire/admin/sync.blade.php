@use('App\Enums\SyncStatus')
@use('App\Support\Format')
<div class="space-y-6" wire:poll.15s>
    <x-admin-tabs />

    <p class="text-sm text-muted">{{ __('admin.sync_intro') }}</p>

    @if ($message)
        <div class="alert-success" role="status">{{ $message }}</div>
    @endif

    <x-card flush class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="table-head">
                <tr>
                    <th class="px-5 py-3">{{ __('admin.sync_job') }}</th>
                    <th class="px-5 py-3">{{ __('admin.sync_started') }}</th>
                    <th class="px-5 py-3">{{ __('admin.sync_finished') }}</th>
                    <th class="px-5 py-3">{{ __('admin.status') }}</th>
                    <th class="px-5 py-3 text-right">{{ __('admin.sync_rows') }}</th>
                    <th class="px-5 py-3">{{ __('admin.sync_error') }}</th>
                    <th class="px-5 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-navy-700">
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
                    <tr wire:key="sync-{{ $job->value }}" data-sync-job="{{ $job->value }}" class="align-top">
                        <td class="px-5 py-3">
                            <div class="font-semibold">{{ __('admin.sync_jobs.'.$job->value) }}</div>
                            <code class="text-xs text-muted">{{ $job->value }}</code>
                        </td>
                        <td class="whitespace-nowrap px-5 py-3">{{ $run ? Format::asOf($run->started_at) : Format::NA }}</td>
                        <td class="whitespace-nowrap px-5 py-3">{{ $run?->finished_at ? Format::asOf($run->finished_at) : Format::NA }}</td>
                        <td class="px-5 py-3">
                            <x-badge :tone="$tone" data-status>{{ $run ? __('admin.sync_status.'.$run->status->value) : __('admin.sync_never') }}</x-badge>
                        </td>
                        <td class="px-5 py-3 text-right">{{ $run ? Format::number((float) $run->rows_changed) : Format::NA }}</td>
                        <td class="max-w-xs px-5 py-3" data-sync-error>
                            @if (filled($run?->error))
                                <details>
                                    <summary class="cursor-pointer break-words text-negative">{{ \Illuminate\Support\Str::limit($run->error, 80) }}</summary>
                                    <p class="mt-2 whitespace-pre-wrap break-words text-xs text-muted">{{ $run->error }}</p>
                                </details>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="px-5 py-3 text-right">
                            <button type="button" wire:click="runNow('{{ $job->value }}')" wire:loading.attr="disabled" class="btn-secondary !px-3 !py-1 !text-xs">{{ __('admin.sync_run_now') }}</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-card>
</div>
