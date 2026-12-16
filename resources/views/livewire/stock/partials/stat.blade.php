{{--
    One Ratio of the key stats (STK-3): label and formatted value; N/A when Missing (with a hint), "N/A for banks" when it does not apply (STK-4).
    Expects $stock and $key; $variant is 'row' (label left, value right) or 'tile' (label above value).
--}}
@use('App\Support\RatioCatalog')
@php
    $variant ??= 'row';
    $value = RatioCatalog::value($stock, $key);
    $applies = RatioCatalog::appliesTo($stock, $key);
    $missing = $value === null || ! $applies;
    $signed = ! $missing && RatioCatalog::DEFINITIONS[$key]['format'] === 'growth';
@endphp

<div @class([
    'flex min-h-9 items-baseline justify-between gap-3 border-b border-line/60 py-2' => $variant === 'row',
    'border-t border-line/70 py-2' => $variant === 'tile',
]) data-stat="{{ $key }}">
    <dt @class(['text-[13px] text-muted' => $variant === 'row', 'text-xs text-subtle' => $variant === 'tile'])>{{ RatioCatalog::label($key) }}</dt>
    <dd @class([
        'whitespace-nowrap tabular-nums',
        'text-sm' => $variant === 'row',
        'mt-0.5 text-[15px] leading-6' => $variant === 'tile',
        'font-semibold text-primary' => ! $missing && ! $signed,
        'font-semibold '.\App\Support\Format::changeClass($signed ? (float) $value : null) => $signed,
        'font-medium text-subtle' => $missing,
    ])>
        @if (! $applies)
            <span title="{{ __('ratios.na_for_banks_hint') }}">{{ __('ratios.na_for_banks') }}</span>
        @else
            {{ RatioCatalog::format($key, $value) }}
            @if ($value === null)
                <span class="ml-0.5 cursor-help align-middle text-xs font-normal text-subtle" title="{{ __('ratios.unavailable_hint') }}">ⓘ<span class="sr-only">{{ __('ratios.unavailable_hint') }}</span></span>
            @endif
        @endif
    </dd>
</div>
