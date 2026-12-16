{{-- One triggered-alert notification, worded in the viewer's language from its data payload (ALT-3). Usage: <x-notification-line :data="$notification->data" /> --}}
@props(['data'])

@php
    use App\Enums\AlertType;
    use App\Support\Format;

    $type = AlertType::tryFrom((string) ($data['type'] ?? ''));
    $threshold = isset($data['threshold']) ? (float) $data['threshold'] : null;
    $observed = isset($data['observed']) ? (float) $data['observed'] : null;
    $values = [
        'ticker' => $data['ticker'] ?? '',
        'threshold' => match ($type) {
            AlertType::PriceAbove, AlertType::PriceBelow => Format::rupiah($threshold),
            AlertType::DailyMove => Format::percent($threshold),
            AlertType::VolumeSpike => Format::multiple($threshold),
            default => Format::number($threshold),
        },
        'observed' => match ($type) {
            AlertType::PriceAbove, AlertType::PriceBelow => Format::rupiah($observed),
            AlertType::DailyMove => Format::percent($observed, true),
            AlertType::VolumeSpike => Format::multiple($observed),
            default => Format::number($observed),
        },
        'headline' => $data['headline'] ?? '',
    ];
@endphp

<span {{ $attributes }}>
    <a href="{{ route('stocks.show', ['stock' => $data['ticker'] ?? '']) }}" wire:navigate class="font-semibold text-accent hover:underline">{{ $data['ticker'] ?? '' }}</a>
    @if ($type)
        {{ __('alerts.notification.'.$type->value, $values) }}
    @endif
    @if ($type === AlertType::News && ! empty($data['url']))
        <a href="{{ $data['url'] }}" target="_blank" rel="noopener noreferrer" class="text-muted underline hover:text-primary">{{ __('alerts.read_article') }}</a>
    @endif
</span>
