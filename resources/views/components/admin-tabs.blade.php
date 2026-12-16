{{-- Admin sub-navigation (ADM-1..3): tabs on top of every admin page. A tab shows when its route exists. --}}
@php
    $tabs = collect([
        ['route' => 'admin.users', 'label' => __('admin.users_title'), 'icon' => 'user'],
        ['route' => 'admin.universe', 'label' => __('admin.universe_title'), 'icon' => 'list'],
        ['route' => 'admin.sync', 'label' => __('admin.sync_title'), 'icon' => 'arrow-path'],
    ])->filter(fn (array $tab): bool => \Illuminate\Support\Facades\Route::has($tab['route']));
@endphp

<nav class="tab-list" aria-label="{{ __('admin.sections') }}" data-admin-tabs>
    @foreach ($tabs as $tab)
        @php $active = request()->routeIs($tab['route']); @endphp
        <a
            href="{{ route($tab['route']) }}"
            wire:navigate
            @if ($active) aria-current="page" @endif
            @class(['tab', 'tab-active' => $active])
        ><x-icon :name="$tab['icon']" @class(['size-4', 'text-accent' => $active]) />{{ $tab['label'] }}</a>
    @endforeach
</nav>
