<div x-data="{ showModal: false }" class="relative">
    <!-- Bell Icon Button -->
    <button
        @click="showModal = true"
        type="button"
        class="relative text-gray-500 hover:text-primary-500 dark:text-gray-400 mx-2"
        title="Notifications"
    >
        @php $count = DB::table('notifications')->where('user_id', auth()->user()->id)->where('read', 0)->count(); @endphp <!-- Replace with real notification count -->

        @if ($count > 0)
        <x-heroicon-o-bell-alert class="w-6 h-6" />
        @else
        <x-heroicon-o-bell class="w-6 h-6" />
        @endif
    </button>

    <!-- Modal -->
    <div
        x-show="showModal"
        x-transition
        @keydown.escape.window="showModal = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50"
    >
        <div @click.away="showModal = false" class="bg-white dark:bg-gray-900 rounded-xl shadow-xl notification_modal w-full p-6" style="max-width: 600px; margin: 0px 20px">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-bold">Notifications</h2>
                <button @click="showModal = false" class="text-gray-500 hover:text-red-600">
                    <x-heroicon-o-x-mark class="w-5 h-5" />
                </button>
            </div>

            <div class="space-y-2" style="max-height: 50vh; overflow-y: auto;">
                @php
                    use Illuminate\Support\Facades\DB;

                    $userId = auth()->id();

                    // Mark all as read before displaying
                    DB::table('notifications')
                        ->where('user_id', $userId)
                        ->where('read', 0)
                        ->update(['read' => 1]);

                    // Get all notifications
                    $notifications = DB::table('notifications')
                        ->where('user_id', $userId)
                        ->orderBy('created_at', 'desc')
                        ->get();
                @endphp

                @if ($notifications->count())
                    @foreach ($notifications as $notification)
                        <div class="mb-2">
                            <p class="text-sm text-gray-700 dark:text-gray-300 font-medium">
                                {{ $notification->title ?? 'Notification' }}
                            </p>
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                {{ $notification->message ?? '' }}
                            </p>
                            <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($notification->created_at)->diffForHumans() }}</span>
                        </div>
                    @endforeach
                @else
                    <p class="text-sm text-gray-700 dark:text-gray-300">You have no new notifications.</p>
                @endif
            </div>
        </div>
    </div>
</div>

