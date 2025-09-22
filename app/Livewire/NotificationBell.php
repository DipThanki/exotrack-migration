<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;

class NotificationBell extends Component
{
    public $notifications = [];
    public $unreadCount = 0;
    public $showDropdown = false;

    protected $listeners = ['refreshNotifications' => 'loadNotifications'];

    public function mount()
    {
        $this->loadNotifications();
    }

    public function loadNotifications()
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        // Get latest 10 notifications
        $this->notifications = Notification::where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'title' => $notification->title,
                    'message' => $notification->message,
                    'read' => $notification->read,
                    'created_at' => $notification->created_at,
                    'object_type' => $notification->object_type,
                    'object_id' => $notification->object_id,
                    'redirect_url' => $this->getNotificationUrl($notification),
                ];
            });

        // Get unread count
        $this->unreadCount = Notification::where('user_id', $user->id)
            ->where('read', false)
            ->count();
    }
    
    /**
     * Generate the appropriate URL for notification redirection
     */
    protected function getNotificationUrl($notification)
    {
        if (!$notification->object_type || !$notification->object_id) {
            return null;
        }

        // Generate URLs based on object type
        switch ($notification->object_type) {
            case 'request':
                return route('filament.admin.resources.requests.view', [
                    'record' => $notification->object_id
                ]);
                
            case 'project':
                return route('filament.admin.resources.projects.view', [
                    'record' => $notification->object_id
                ]);
                
            case 'contract':
                return route('filament.admin.resources.contracts.view', [
                    'record' => $notification->object_id
                ]);
                
            case 'fo_scheduling':
            case 'scheduling_sheet':
                return route('filament.admin.resources.fo-schedulings.view', [
                    'record' => $notification->object_id
                ]);
                
            case 'user':
                return route('filament.admin.resources.users.edit', [
                    'record' => $notification->object_id
                ]);
                
            case 'security':
                // For security notifications, redirect to change password page
                return route('filament.admin.pages.change-password');
                
            default:
                // For unknown types, try to build a generic resource URL
                $resourceSlug = str_replace('_', '-', $notification->object_type) . 's';
                try {
                    return route("filament.admin.resources.{$resourceSlug}.view", [
                        'record' => $notification->object_id
                    ]);
                } catch (\Exception $e) {
                    // If route doesn't exist, return null
                    return null;
                }
        }
    }

    public function toggleDropdown()
    {
        $this->showDropdown = !$this->showDropdown;
        
        // Don't mark as read automatically anymore
        // Let users click on notifications to mark them as read
    }

    public function markAsRead($notificationId)
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        $notification = Notification::where('id', $notificationId)
            ->where('user_id', $user->id)
            ->first();
            
        if ($notification) {
            $notification->update(['read' => true]);
            
            // Get the redirect URL
            $redirectUrl = $this->getNotificationUrl($notification);
            
            if ($redirectUrl) {
                // Redirect to the appropriate page
                return redirect()->to($redirectUrl);
            }
        }

        $this->loadNotifications();
        $this->emit('notificationRead');
    }

    public function markAllAsRead()
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        Notification::where('user_id', $user->id)
            ->where('read', false)
            ->update(['read' => true]);

        $this->loadNotifications();
        $this->emit('notificationRead');
    }

    public function refreshNotifications()
    {
        $this->loadNotifications();
    }

    public function render()
    {
        return view('livewire.notification-bell');
    }
}