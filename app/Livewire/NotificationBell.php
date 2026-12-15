<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The top-bar alert bell (NAV-3, ALT-3): unread count and the latest Notifications, refreshed every minute.
 */
class NotificationBell extends Component
{
    public const LATEST = 20;

    public function markAllRead(): void
    {
        $this->user()->unreadNotifications->markAsRead();
    }

    private function user(): User
    {
        return Auth::user();
    }

    public function render()
    {
        $user = $this->user();

        return view('livewire.notification-bell', [
            'unreadCount' => $user->unreadNotifications()->count(),
            'notifications' => $user->notifications()->limit(self::LATEST)->get(),
        ]);
    }
}
