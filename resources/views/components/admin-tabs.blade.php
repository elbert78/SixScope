{{-- Admin sub-navigation (ADM-1..3): tabs on top of every admin page. A tab shows when its route exists. --}}
@php
    $tabs = collect([
        ['route' => 'admin.users', 'label' => __('admin.users_title')],
        ['route' => 'admin.universe', 'label' => __('admin.universe_title')],
        ['route' => 'admin.sync', 'label' => __('admin.sync_title')],
    ])->filter(fn (array $tab): bool => \Illuminate\Support\Facades\Route::has($tab['route']));
@endphp

<nav class="flex gap-1 border-b border-navy-700" aria-label="{{ __('admin.sections') }}" data-admin-tabs>
    @foreach ($tabs as $tab)
        @php $active = request()->routeIs($tab['route']); @endphp
        <a
            href="{{ route($tab['route']) }}"
            wire:navigate
            @if ($active) aria-current="page" @endif
            @class([
                '-mb-px border-b-2 px-4 py-2.5 text-sm font-medium transition',
                'border-accent text-white' => $active,
                'border-transparent text-muted hover:text-white' => ! $active,
            ])
        >{{ $tab['label'] }}</a>
    @endforeach
</nav>
