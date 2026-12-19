{{--
    Shared auth card: brand, optional icon tile, heading (24px) and description (14px) inside one framed card.
    Props: heading, subheading, icon (x-icon name for a 40px tile above the heading), tone (green|warning).
    Slots: default (form or actions), footer (hairline-separated note or link at the bottom of the card).
--}}
@props(['heading', 'subheading' => null, 'icon' => null, 'tone' => 'green'])

<section class="auth-card" aria-labelledby="auth-heading">
    <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center rounded-control">
        <x-logo class="gap-2.5 [&>svg]:size-8" />
    </a>

    @if ($icon)
        <div class="mt-6">
            <span @class([
                'icon-tile icon-tile-lg',
                'icon-tile-green' => $tone === 'green',
                '[--tile:var(--color-warning)]' => $tone === 'warning',
            ]) aria-hidden="true">
                <x-icon :name="$icon" class="size-5" />
            </span>
        </div>
    @endif

    <h1 id="auth-heading" @class(['text-2xl leading-8 font-semibold tracking-[-0.025em] text-primary', 'mt-5' => $icon, 'mt-6' => ! $icon])>{{ $heading }}</h1>
    @if ($subheading)
        <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $subheading }}</p>
    @endif

    <div class="mt-7">
        @if (session('status'))
            <div class="alert-success mb-5" role="status">
                <x-icon name="check-circle" class="size-5 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        {{ $slot }}
    </div>

    @isset($footer)
        <div class="mt-6 border-t border-line pt-5 text-sm leading-relaxed text-muted">{{ $footer }}</div>
    @endisset
</section>
