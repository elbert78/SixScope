@use('App\Support\Format')
<div class="relative" wire:poll.60s x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = ! open" data-alert-bell class="relative rounded-full border border-navy-700 bg-navy-900 p-2.5 text-muted transition hover:text-white" aria-label="{{ __('alerts.bell_label') }}" aria-haspopup="true" :aria-expanded="open.toString()">
        <x-icon name="bell" />
        @if ($unreadCount > 0)
            <span class="absolute -right-1 -top-1 flex min-w-5 items-center justify-center rounded-full bg-accent px-1 text-xs font-bold leading-5 text-navy-950" data-unread-count>{{ $unreadCount > 99 ? '99+' : Format::number((float) $unreadCount) }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak class="absolute right-0 z-40 mt-3 w-96 overflow-hidden rounded-xl border border-navy-700 bg-navy-900 shadow-xl shadow-black/40" data-bell-menu>
        <div class="flex items-center justify-between border-b border-navy-700 px-4 py-3">
            <h2 class="text-sm font-semibold text-white">{{ __('alerts.notifications') }}</h2>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllRead" class="text-xs font-medium text-accent hover:underline">{{ __('alerts.mark_all_read') }}</button>
            @endif
        </div>

        <div class="max-h-[28rem] overflow-y-auto">

        @forelse ($notifications as $notification)
            <div wire:key="bell-{{ $notification->id }}" @class(['border-b border-navy-700 px-4 py-3 text-sm', 'bg-navy-800/60' => $notification->read_at === null])>
                <x-notification-line :data="$notification->data" />
                <div class="mt-1 text-xs text-subtle">{{ Format::asOf($notification->created_at) }}</div>
            </div>
        @empty
            <p class="px-4 py-6 text-center text-sm text-muted">{{ __('alerts.no_notifications') }}</p>
        @endforelse
        </div>

        <a href="{{ route('alerts') }}" wire:navigate class="block px-4 py-3 text-center text-xs font-medium text-accent hover:bg-navy-800">{{ __('alerts.view_all') }}</a>
    </div>
</div>
