{{-- SixScope mark (six rising bars inside a scope ring) and wordmark. --}}
@props(['wordmark' => true])

<span {{ $attributes->class('inline-flex items-center gap-3') }}>
    <svg class="size-9 shrink-0 text-accent" viewBox="0 0 36 36" fill="none" aria-hidden="true">
        <circle cx="18" cy="18" r="16" stroke="currentColor" stroke-width="2" opacity="0.45" />
        <path d="M9 24l4-5 4 3 4-7 6 5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
        <circle cx="27" cy="15" r="2" fill="currentColor" />
    </svg>
    @if ($wordmark)
        <span class="text-lg font-semibold tracking-tight text-primary">Six<span class="text-accent">Scope</span></span>
    @endif
</span>
