<div>
    <style>
        .notification-scroll::-webkit-scrollbar {
            width: 6px;
        }
        .notification-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .notification-scroll::-webkit-scrollbar-thumb {
            background-color: rgb(156 163 175);
            border-radius: 3px;
        }
        .notification-scroll::-webkit-scrollbar-thumb:hover {
            background-color: rgb(107 114 128);
        }
    </style>

    <div class="relative inline-block" x-data="{ open: @entangle('showDropdown') }">
        <!-- Notification Bell Button -->
        <button 
            wire:click="toggleDropdown" 
            type="button" 
            class="fi-icon-btn relative fi-color-gray fi-icon-btn-color-gray fi-size-lg fi-icon-btn-size-lg flex items-center justify-center rounded-lg border border-transparent p-2 text-gray-500 transition duration-75 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-600 focus:ring-offset-2 dark:text-gray-400 dark:hover:bg-gray-800 dark:focus:ring-offset-gray-900"
            title="{{ __('admin_extended.notifications') ?? 'Notifications' }}"
        >
            <svg class="fi-icon-btn-icon h-6 w-6" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 2a6 6 0 00-6 6c0 1.887-.454 3.665-1.257 5.234a.75.75 0 00.515 1.076 32.91 32.91 0 003.256.508 3.5 3.5 0 006.972 0 32.903 32.903 0 003.256-.508.75.75 0 00.515-1.076A11.448 11.448 0 0116 8a6 6 0 00-6-6zM8.05 14.943a33.54 33.54 0 003.9 0 2 2 0 01-3.9 0z" clip-rule="evenodd" />
            </svg>
            
            <!-- Unread Count Badge -->
            @if($unreadCount > 0)
                <span class="absolute -top-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-danger-600 text-xs font-medium text-white ring-2 ring-white dark:ring-gray-900">
                    {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                </span>
            @endif
        </button>
        
        <!-- Notification Dropdown -->
        <div 
            x-show="open" 
            x-transition:enter="transition ease-out duration-200" 
            x-transition:enter-start="opacity-0 translate-y-1" 
            x-transition:enter-end="opacity-100 translate-y-0" 
            x-transition:leave="transition ease-in duration-150" 
            x-transition:leave-start="opacity-100 translate-y-0" 
            x-transition:leave-end="opacity-0 translate-y-1"
            @click.outside="open = false; $wire.closeDropdown();"
            class="absolute z-[9999] mt-2 rounded-xl bg-white shadow-2xl ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
            style="right: 0; top: 100%; pointer-events: auto; transform: translateX(0); width: 480px; max-width: 95vw;"
        >
            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">{{ __('admin_extended.notifications') ?? 'Notifications' }}</h3>
                    @if($unreadCount > 0)
                        <button 
                            wire:click="markAllAsRead" 
                            class="text-sm text-primary-600 hover:text-primary-800 dark:text-primary-400 dark:hover:text-primary-200 font-medium transition-colors"
                        >
                            {{ __('admin_extended.mark_all_as_read') ?? 'Mark all as read' }}
                        </button>
                    @endif
                </div>
                
                <!-- Pagination Info -->
                @if($totalNotifications > 0)
                    <div class="mt-3 text-xs text-gray-500 dark:text-gray-400 text-center">
                        Showing {{ $this->getStartRecord() }}-{{ $this->getEndRecord() }} of {{ $totalNotifications }} notifications
                    </div>
                @endif
            </div>
            
            <!-- Scrollable Notifications List -->
            <div class="notification-scroll max-h-96 overflow-y-auto overscroll-contain" style="scrollbar-width: thin; scrollbar-color: rgb(156 163 175) transparent;">
                <div class="px-3 py-2 space-y-1">
                    <!-- Loading State -->
                    <div wire:loading wire:target="toggleDropdown,loadNotifications" class="py-12 text-center">
                        <div class="mx-auto h-8 w-8 animate-spin rounded-full border-4 border-gray-300 border-t-primary-600 dark:border-gray-600 dark:border-t-primary-400"></div>
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">Loading notifications...</p>
                    </div>
                    
                    <!-- Notifications List -->
                    <div wire:loading.remove wire:target="toggleDropdown,loadNotifications">
                    @forelse($notifications as $notification)
                        <div 
                            wire:click="markAsRead('{{ $notification['id'] }}')"
                            class="group flex cursor-pointer items-start space-x-3 rounded-lg p-3 transition-all duration-150 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-primary-600/20 focus:bg-gray-50 dark:hover:bg-gray-800 dark:focus:bg-gray-800 {{ !$notification['read'] ? 'bg-primary-50 border-l-4 border-primary-500 dark:bg-primary-950/20 dark:border-primary-400' : '' }}"
                            @if($notification['redirect_url'])
                                title="Click to view details"
                            @endif
                            tabindex="0"
                        >
                            <!-- Icon -->
                            <div class="flex-shrink-0 mt-0.5">
                                @switch($notification['object_type'])
                                    @case('project')
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-success-100 dark:bg-success-900/20">
                                            <svg class="h-4 w-4 text-success-600 dark:text-success-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                            </svg>
                                        </div>
                                        @break
                                    @case('request')
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-primary-100 dark:bg-primary-900/20">
                                            <svg class="h-4 w-4 text-primary-600 dark:text-primary-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                        </div>
                                        @break
                                    @case('contract')
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-purple-100 dark:bg-purple-900/20">
                                            <svg class="h-4 w-4 text-purple-600 dark:text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                        </div>
                                        @break
                                    @case('fo_scheduling')
                                    @case('scheduling_sheet')
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-warning-100 dark:bg-warning-900/20">
                                            <svg class="h-4 w-4 text-warning-600 dark:text-warning-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                        @break
                                    @case('user')
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-info-100 dark:bg-info-900/20">
                                            <svg class="h-4 w-4 text-info-600 dark:text-info-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                            </svg>
                                        </div>
                                        @break
                                    @case('security')
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-danger-100 dark:bg-danger-900/20">
                                            <svg class="h-4 w-4 text-danger-600 dark:text-danger-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-.833-1.964-.833-2.732 0L3.082 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                                            </svg>
                                        </div>
                                        @break
                                    @default
                                        <div class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-800">
                                            <svg class="h-4 w-4 text-gray-600 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                            </svg>
                                        </div>
                                @endswitch
                            </div>
                            
                            <!-- Content -->
                            <div class="min-w-0 flex-1">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100 leading-tight">
                                            {{ $notification['title'] }}
                                        </p>
                                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400 line-clamp-2 leading-relaxed">
                                            {{ Str::limit($notification['message'], 120) }}
                                        </p>
                                        <div class="mt-2 flex items-center gap-2 flex-wrap">
                                            <p class="text-xs text-gray-500 dark:text-gray-500 whitespace-nowrap">
                                                {{ $notification['created_at']->diffForHumans() }}
                                            </p>
                                            @if($notification['object_type'])
                                                <span class="text-xs text-gray-400 dark:text-gray-500">•</span>
                                                <span class="inline-flex items-center rounded-md bg-gray-50 px-2 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/10 dark:bg-gray-400/10 dark:text-gray-400 dark:ring-gray-400/20 capitalize whitespace-nowrap">
                                                    {{ str_replace('_', ' ', $notification['object_type']) }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                    @if($notification['redirect_url'])
                                        <div class="flex-shrink-0 ml-3">
                                            <svg class="h-4 w-4 text-gray-400 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                            </svg>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            
                            <!-- Unread Indicator -->
                            @if(!$notification['read'])
                                <div class="flex-shrink-0 mt-2">
                                    <div class="h-2 w-2 rounded-full bg-primary-600"></div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <div class="mx-auto h-16 w-16 rounded-full bg-gray-100 flex items-center justify-center dark:bg-gray-800">
                                <svg class="h-8 w-8 text-gray-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.403-1.852A8.978 8.978 0 0019 12V8a6 6 0 10-12 0v4a8.978 8.978 0 00.403 3.148L6 17h5"></path>
                                </svg>
                            </div>
                            <p class="mt-4 text-sm font-medium text-gray-900 dark:text-gray-100">{{ __('admin_extended.no_notifications') ?? 'No notifications yet' }}</p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">We'll notify you when something needs your attention.</p>
                            <!-- Debug Info -->
                            <div class="mt-4 text-xs text-gray-400">
                                <p>Debug: User ID: {{ Auth::id() ?? 'No user' }}</p>
                                <p>Debug: Notifications count: {{ count($notifications) }}</p>
                                <p>Debug: Total notifications: {{ $totalNotifications }}</p>
                                <p>Debug: Unread count: {{ $unreadCount }}</p>
                                <p>Debug: Show dropdown: {{ $showDropdown ? 'Yes' : 'No' }}</p>
                            </div>
                        </div>
                    @endforelse
                    </div>
                </div>
            </div>
            
            <!-- Pagination Controls -->
            @if($totalNotifications > $perPage)
                <div class="px-6 py-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <!-- Previous Page Button -->
                        <button wire:click="previousPage" class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-md transition-colors {{ $currentPage <= 1 ? 'text-gray-400 cursor-not-allowed dark:text-gray-600' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                        >
                            <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                            </svg>
                            Previous
                        </button>
                        
                        <!-- Page Numbers -->
                        <div class="flex items-center space-x-1">
                            @php
                                $totalPages = $this->getTotalPages();
                                $showPages = min(5, $totalPages);
                                $startPage = max(1, $currentPage - 2);
                                $endPage = min($totalPages, $startPage + $showPages - 1);
                                $startPage = max(1, $endPage - $showPages + 1);
                            @endphp
                            
                            @if($startPage > 1)
                                <button wire:click="goToPage(1)" class="px-2 py-1 text-xs font-medium rounded text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800">1</button>
                                @if($startPage > 2)
                                    <span class="text-xs text-gray-400 dark:text-gray-600">…</span>
                                @endif
                            @endif
                            
                            @for($i = $startPage; $i <= $endPage; $i++)
                                <button wire:click="goToPage({{ $i }})" class="px-2 py-1 text-xs font-medium rounded {{ $i === $currentPage ? 'bg-primary-600 text-white' : 'text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800' }}">{{ $i }}</button>
                            @endfor
                            
                            @if($endPage < $totalPages)
                                @if($endPage < $totalPages - 1)
                                    <span class="text-xs text-gray-400 dark:text-gray-600">…</span>
                                @endif
                                <button wire:click="goToPage({{ $totalPages }})" class="px-2 py-1 text-xs font-medium rounded text-gray-700 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-800">{{ $totalPages }}</button>
                            @endif
                        </div>
                        
                        <!-- Next Page Button -->
                        <button 
                            wire:click="nextPage" 
                            @if(!$hasMorePages) disabled @endif
                            class="inline-flex items-center px-3 py-1.5 text-xs font-medium rounded-md transition-colors {{ !$hasMorePages ? 'text-gray-400 cursor-not-allowed dark:text-gray-600' : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:text-gray-300 dark:hover:bg-gray-800 dark:hover:text-gray-100' }}"
                        >
                            Next
                            <svg class="h-4 w-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
