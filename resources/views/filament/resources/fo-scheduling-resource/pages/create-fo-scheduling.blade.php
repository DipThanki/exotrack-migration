<x-filament-panels::page>
    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-semibold text-gray-900 dark:text-white">
                Available Requests for FO Scheduling
            </h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                Select the requests you want to include in this FO schedule. Only requests with "FO Preparation" status are shown.
            </p>
        </div>
        
        {{ $this->table }}
    </div>
</x-filament-panels::page>
