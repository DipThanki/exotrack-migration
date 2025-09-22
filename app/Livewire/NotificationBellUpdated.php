<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

class NotificationBellUpdated extends Component
{
    use WithPagination;
    
    public $notifications = [];
    public $unreadCount = 0;
    public $showDropdown = false;
    public $currentPage = 1;
    public $perPage = 10;
    public $hasMorePages = false;
    public $totalNotifications = 0;

    protected $listeners = ['notificationRead' => '$refresh'];

    public function mount()
    {
        // Only load unread count on mount for performance
        $this->loadUnreadCount();
    }

    public function loadNotifications()
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }

        // Get total count
        $this->totalNotifications = Notification::where('user_id', $user->id)->count();
        
        // Calculate offset
        $offset = ($this->currentPage - 1) * $this->perPage;
        
        // Get paginated notifications
        $notificationQuery = Notification::where('user_id', $user->id)
            ->latest()
            ->offset($offset)
            ->limit($this->perPage);
            
        $this->notifications = $notificationQuery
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
            })->toArray();
            
        // Check if there are more pages
        $this->hasMorePages = $this->totalNotifications > ($this->currentPage * $this->perPage);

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
                // Use the correct request details route
                if (Route::has('filament.admin.resources.requests.request-details')) {
                    return route('filament.admin.resources.requests.request-details', [
                        'record' => $notification->object_id
                    ]);
                }
                // Fallback to view route if exists
                if (Route::has('filament.admin.resources.requests.view')) {
                    return route('filament.admin.resources.requests.view', [
                        'record' => $notification->object_id
                    ]);
                }
                break;
                
            case 'project':
                if (Route::has('filament.admin.resources.projects.view')) {
                    return route('filament.admin.resources.projects.view', [
                        'record' => $notification->object_id
                    ]);
                }
                if (Route::has('filament.admin.resources.projects.edit')) {
                    return route('filament.admin.resources.projects.edit', [
                        'record' => $notification->object_id
                    ]);
                }
                break;
                
            case 'contract':
                if (Route::has('filament.admin.resources.contracts.view')) {
                    return route('filament.admin.resources.contracts.view', [
                        'record' => $notification->object_id
                    ]);
                }
                if (Route::has('filament.admin.resources.contracts.edit')) {
                    return route('filament.admin.resources.contracts.edit', [
                        'record' => $notification->object_id
                    ]);
                }
                break;
                
            case 'fo_scheduling':
            case 'scheduling_sheet':
                if (Route::has('filament.admin.resources.fo-schedulings.view')) {
                    return route('filament.admin.resources.fo-schedulings.view', [
                        'record' => $notification->object_id
                    ]);
                }
                if (Route::has('filament.admin.resources.fo-schedulings.edit')) {
                    return route('filament.admin.resources.fo-schedulings.edit', [
                        'record' => $notification->object_id
                    ]);
                }
                break;
                
            case 'user':
                if (Route::has('filament.admin.resources.users.edit')) {
                    return route('filament.admin.resources.users.edit', [
                        'record' => $notification->object_id
                    ]);
                }
                break;
                
            case 'security':
                // For security notifications, redirect to change password page
                if (Route::has('filament.admin.pages.change-password')) {
                    return route('filament.admin.pages.change-password');
                }
                break;
                
            default:
                // For unknown types, try to build a generic resource URL
                $resourceSlug = str_replace('_', '-', $notification->object_type) . 's';
                
                // Try view route
                $viewRoute = "filament.admin.resources.{$resourceSlug}.view";
                if (Route::has($viewRoute)) {
                    try {
                        return route($viewRoute, ['record' => $notification->object_id]);
                    } catch (\Exception $e) {
                        // Continue to next option
                    }
                }
                
                // Try edit route
                $editRoute = "filament.admin.resources.{$resourceSlug}.edit";
                if (Route::has($editRoute)) {
                    try {
                        return route($editRoute, ['record' => $notification->object_id]);
                    } catch (\Exception $e) {
                        // Continue
                    }
                }
                break;
        }
        
        return null;
    }

    public function toggleDropdown()
    {
        $this->showDropdown = !$this->showDropdown;
        
        // Always load notifications when dropdown is opened to ensure fresh data
        if ($this->showDropdown) {
            $this->loadNotifications();
        }
    }
    
    public function closeDropdown()
    {
        $this->showDropdown = false;
    }
    
    public function openDropdown()
    {
        $this->showDropdown = true;
        // Always load notifications when dropdown is opened
        // This ensures we have the latest data
        $this->loadNotifications();
    }
    
    public function debugNotifications()
    {
        $user = Auth::user();
        if (!$user) {
            return ['error' => 'No user'];
        }
        
        $totalCount = Notification::where('user_id', $user->id)->count();
        $unreadCount = Notification::where('user_id', $user->id)->where('read', false)->count();
        
        return [
            'user_id' => $user->id,
            'total_notifications' => $totalCount,
            'unread_count' => $unreadCount,
            'notifications_in_component' => count($this->notifications),
            'showDropdown' => $this->showDropdown
        ];
    }
    
    /**
     * Load only unread count for performance
     */
    public function loadUnreadCount()
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }
        
        $this->unreadCount = Notification::where('user_id', $user->id)
            ->where('read', false)
            ->count();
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
            // Mark as read
            $notification->update(['read' => true]);
            
            // Get the redirect URL
            $redirectUrl = $this->getNotificationUrl($notification);
            
            if ($redirectUrl) {
                // Close dropdown before redirecting
                $this->showDropdown = false;
                
                // Redirect to the appropriate page
                return redirect()->to($redirectUrl);
            }
        }

        // If no redirect, just reload notifications
        $this->loadNotifications();
    }
    
    public function markAllAsRead()
    {
        $user = Auth::user();
        if (!$user) {
            return;
        }
        
        // Mark all notifications as read
        Notification::where('user_id', $user->id)
            ->where('read', false)
            ->update(['read' => true]);
            
        // Reload notifications to update the UI
        $this->loadNotifications();
        
        // Dispatch event for any listeners
        $this->dispatch('notificationRead');
    }

    public function refreshNotifications()
    {
        $this->loadNotifications();
    }
    
    public function nextPage()
    {
        if ($this->hasMorePages) {
            $this->currentPage++;
            $this->loadNotifications();
        }
    }
    
    public function previousPage()
    {
        if ($this->currentPage > 1) {
            $this->currentPage--;
            $this->loadNotifications();
        }
    }
    
    public function goToPage($page)
    {
        $maxPage = ceil($this->totalNotifications / $this->perPage);
        if ($page >= 1 && $page <= $maxPage) {
            $this->currentPage = $page;
            $this->loadNotifications();
        }
    }
    
    public function getTotalPages()
    {
        return ceil($this->totalNotifications / $this->perPage);
    }
    
    public function getStartRecord()
    {
        return ($this->currentPage - 1) * $this->perPage + 1;
    }
    
    public function getEndRecord()
    {
        return min($this->currentPage * $this->perPage, $this->totalNotifications);
    }

    public function render()
    {
        return view('livewire.notification-bell-updated');
    }
}
