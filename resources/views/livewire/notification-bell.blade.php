@use('App\Support\Format')
<div class="relative" wire:poll.60s x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
    <button type="button" @click="open = ! open" data-alert-bell class="btn-icon relative" aria-label="{{ __('alerts.bell_label') }}" aria-haspopup="true" :aria-expanded="open.toString()">
        <x-icon name="bell" class="size-[18px]" />
        @if ($unreadCount > 0)
            <span class="absolute -top-1.5 -right-1.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-accent px-1 text-[10px] font-bold text-navy-950 tabular-nums shadow-[0_0_10px_var(--color-glow-green)]" data-unread-count>{{ $unreadCount > 99 ? '99+' : Format::number((float) $unreadCount) }}</span>
        @endif
    </button>

    <div x-show="open" x-cloak class="dropdown absolute right-0 z-40 mt-2 w-96 overflow-hidden !p-0" data-bell-menu>
        <div class="flex items-center justify-between border-b border-line px-4 py-3">
            <h2 class="text-sm font-semibold text-primary">{{ __('alerts.notifications') }}</h2>
            @if ($unreadCount > 0)
                <button type="button" wire:click="markAllRead" class="text-xs font-medium text-accent hover:underline">{{ __('alerts.mark_all_read') }}</button>
            @endif
        </div>

        <div class="max-h-[28rem] overflow-y-auto">

        @forelse ($notifications as $notification)
            <div wire:key="bell-{{ $notification->id }}" @class(['relative border-b border-line px-4 py-3 text-sm', 'bg-hover/50' => $notification->read_at === null])>
                @if ($notification->read_at === null)
                    <span class="glow-dot absolute top-[1.1rem] left-1.5 text-accent" aria-hidden="true"></span>
                @endif
                <x-notification-line :data="$notification->data" />
                <div class="mt-1 text-xs text-subtle tabular-nums">{{ Format::asOf($notification->created_at) }}</div>
            </div>
        @empty
            <div class="flex flex-col items-center gap-2 px-4 py-8 text-center">
                <span class="icon-tile icon-tile-lg icon-tile-neutral"><x-icon name="bell" class="size-5" /></span>
                <p class="text-sm text-muted">{{ __('alerts.no_notifications') }}</p>
            </div>
        @endforelse
        </div>

        <a href="{{ route('alerts') }}" wire:navigate class="block border-t border-line px-4 py-3 text-center text-xs font-medium text-accent hover:bg-hover">{{ __('alerts.view_all') }}</a>
    </div>
</div>
