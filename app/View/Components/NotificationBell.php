<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationBell extends Component
{
    public $notifications;
    public $unreadCount;

    public function __construct()
    {
        $user = Auth::user();
        
        if ($user) {
            // Get latest 5 notifications
            $this->notifications = Notification::where('user_id', $user->id)
                ->latest()
                ->limit(5)
                ->get();
            
            // Get unread count
            $this->unreadCount = Notification::where('user_id', $user->id)
                ->where('read', false)
                ->count();
        } else {
            $this->notifications = collect();
            $this->unreadCount = 0;
        }
    }

    public function render(): View
    {
        return view('components.notification-bell');
    }
}
