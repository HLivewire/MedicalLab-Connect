<?php

namespace App\Livewire\Shared;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Notifications')]
class NotificationCenter extends Component
{
    use WithPagination;

    public function markRead(string $notificationId): void
    {
        $notification = auth()->user()->notifications()->where('id', $notificationId)->first();
        if ($notification) {
            $notification->markAsRead();
        }
    }

    public function markAllRead(): void
    {
        auth()->user()->unreadNotifications->markAsRead();
        $this->dispatch('notify', message: 'All notifications marked as read.');
    }

    public function render(): View
    {
        $notifications = auth()->user()->notifications()->latest()->paginate(15);

        return view('livewire.shared.notification-center', compact('notifications'));
    }
}
