<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <x-heroicon-o-building-office class="w-5 h-5"/>
                {{ __('admin_extended.projects_overview') }}
            </div>
        </x-slot>
        
        <x-slot name="description">
            {{ __('admin_extended.comprehensive_view') }}
        </x-slot>

        <div class="space-y-4">
            <!-- Key Statistics - Horizontal layout to save space -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
                <div class="bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-900/50 dark:to-blue-800/50 p-3 rounded-lg border border-blue-200 dark:border-blue-700">
                    <div class="flex items-center gap-2 mb-1">
                        <x-heroicon-o-building-office class="w-4 h-4 text-blue-600 dark:text-blue-400"/>
                        <p class="text-xs text-blue-600 dark:text-blue-400 font-medium">{{ __('admin.projects') }}</p>
                    </div>
                    <p class="text-xl font-bold text-blue-900 dark:text-blue-100">{{ number_format($stats['total_projects']) }}</p>
                </div>

                <div class="bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/50 dark:to-green-800/50 p-3 rounded-lg border border-green-200 dark:border-green-700">
                    <div class="flex items-center gap-2 mb-1">
                        <x-heroicon-o-currency-dollar class="w-4 h-4 text-green-600 dark:text-green-400"/>
                        <p class="text-xs text-green-600 dark:text-green-400 font-medium">{{ __('admin_extended.total_value') }}</p>
                    </div>
                    <p class="text-xl font-bold text-green-900 dark:text-green-100">{{ number_format($stats['total_value'], 0) }}</p>
                </div>

                <div class="bg-gradient-to-br from-purple-50 to-purple-100 dark:from-purple-900/50 dark:to-purple-800/50 p-3 rounded-lg border border-purple-200 dark:border-purple-700">
                    <div class="flex items-center gap-2 mb-1">
                        <x-heroicon-o-calculator class="w-4 h-4 text-purple-600 dark:text-purple-400"/>
                        <p class="text-xs text-purple-600 dark:text-purple-400 font-medium">{{ __('admin_extended.avg_value') }}</p>
                    </div>
                    <p class="text-xl font-bold text-purple-900 dark:text-purple-100">{{ number_format($stats['avg_value'], 0) }}</p>
                </div>

                <div class="bg-gradient-to-br from-orange-50 to-orange-100 dark:from-orange-900/50 dark:to-orange-800/50 p-3 rounded-lg border border-orange-200 dark:border-orange-700">
                    <div class="flex items-center gap-2 mb-1">
                        <x-heroicon-o-document-text class="w-4 h-4 text-orange-600 dark:text-orange-400"/>
                        <p class="text-xs text-orange-600 dark:text-orange-400 font-medium">{{ __('admin_extended.contract_rate') }}</p>
                    </div>
                    <p class="text-xl font-bold text-orange-900 dark:text-orange-100">{{ $stats['contract_rate'] }}%</p>
                </div>
                
                <div class="bg-gradient-to-br from-indigo-50 to-indigo-100 dark:from-indigo-900/50 dark:to-indigo-800/50 p-3 rounded-lg border border-indigo-200 dark:border-indigo-700">
                    <div class="flex items-center gap-2 mb-1">
                        <x-heroicon-o-paper-airplane class="w-4 h-4 text-indigo-600 dark:text-indigo-400"/>
                        <p class="text-xs text-indigo-600 dark:text-indigo-400 font-medium">{{ __('admin_extended.request_rate') }}</p>
                    </div>
                    <p class="text-xl font-bold text-indigo-900 dark:text-indigo-100">{{ $stats['request_rate'] }}%</p>
                </div>
            </div>

            <!-- Charts and Data - Full width for better visibility -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <!-- Project Status Distribution -->
                <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">{{ __('admin_extended.project_status_distribution') }}</h3>
                    <div class="space-y-2">
                        @foreach($statusDistribution as $status => $count)
                            @php
                                $total = array_sum($statusDistribution);
                                $percentage = $total > 0 ? ($count / $total) * 100 : 0;
                                $color = match($status) {
                                    'draft' => 'bg-yellow-500',
                                    'publish' => 'bg-blue-500', 
                                    'completed' => 'bg-green-500',
                                    default => 'bg-gray-500'
                                };
                                $statusLabel = __('admin_extended.' . strtolower(str_replace(' ', '_', $status)));
                            @endphp
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2 flex-1">
                                    <div class="w-2 h-2 rounded-full {{ $color }}"></div>
                                    <span class="text-xs font-medium text-gray-700 dark:text-gray-300 capitalize">{{ $statusLabel }}</span>
                                    <span class="text-xs text-gray-600 dark:text-gray-400">({{ $count }})</span>
                                </div>
                                <div class="flex items-center gap-2 flex-1">
                                    <div class="w-full max-w-[100px] bg-gray-200 dark:bg-gray-700 rounded-full h-1.5">
                                        <div class="{{ $color }} h-1.5 rounded-full" style="width: {{ $percentage }}%"></div>
                                    </div>
                                    <span class="text-xs text-gray-500 w-12 text-right">{{ number_format($percentage, 1) }}%</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Currency Breakdown -->
                <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">{{ __('admin_extended.currency_breakdown') }}</h3>
                    <div class="space-y-2">
                        @forelse($currencyBreakdown as $currency => $data)
                            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-2">
                                <div class="flex items-center gap-3">
                                    <span class="font-medium text-sm text-gray-900 dark:text-white">{{ $currency }}</span>
                                    <span class="text-xs text-gray-600 dark:text-gray-400">({{ $data['count'] }})</span>
                                </div>
                                <div class="flex gap-4 text-xs">
                                    <span class="text-gray-500">{{ __('admin_extended.total') }}: <span class="font-medium text-gray-900 dark:text-white">{{ number_format($data['total_amount'], 0) }}</span></span>
                                    <span class="text-gray-500">{{ __('admin_extended.avg') }}: <span class="font-medium text-gray-900 dark:text-white">{{ number_format($data['avg_amount'], 0) }}</span></span>
                                </div>
                            </div>
                        @empty
                            <p class="text-gray-500 dark:text-gray-400 text-sm">{{ __('admin_extended.no_currency_data') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Top Projects Table - Optimized layout -->
            <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">{{ __('admin_extended.top_projects_by_value') }}</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="text-left py-2 px-2 font-medium text-gray-900 dark:text-white">{{ __('admin.project') }}</th>
                                <th class="text-left py-2 px-2 font-medium text-gray-900 dark:text-white hidden sm:table-cell">{{ __('admin.applicant') }}</th>
                                <th class="text-right py-2 px-2 font-medium text-gray-900 dark:text-white">{{ __('admin.amount') }}</th>
                                <th class="text-center py-2 px-2 font-medium text-gray-900 dark:text-white">{{ __('admin.status') }}</th>
                                <th class="text-center py-2 px-2 font-medium text-gray-900 dark:text-white hidden lg:table-cell">{{ __('admin_extended.activity') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topProjects as $project)
                                <tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-750">
                                    <td class="py-2 px-2">
                                        <div>
                                            <p class="font-medium text-gray-900 dark:text-white truncate max-w-[200px]">{{ $project['name'] }}</p>
                                            <p class="text-xs text-gray-500 sm:hidden">{{ Str::limit($project['applicant'], 15) }}</p>
                                        </div>
                                    </td>
                                    <td class="py-2 px-2 text-gray-600 dark:text-gray-400 hidden sm:table-cell truncate max-w-[150px]">
                                        {{ $project['applicant'] }}
                                    </td>
                                    <td class="py-2 px-2 text-right">
                                        <span class="font-medium text-gray-900 dark:text-white">{{ $project['currency'] }} {{ number_format($project['amount'], 0) }}</span>
                                    </td>
                                    <td class="py-2 px-2 text-center">
                                        @php
                                            $statusColor = match($project['status']) {
                                                'draft' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300',
                                                'publish' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300',
                                                'completed' => 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300',
                                                default => 'bg-gray-100 text-gray-800 dark:bg-gray-900/50 dark:text-gray-300'
                                            };
                                            $statusLabel = __('admin_extended.' . strtolower(str_replace(' ', '_', $project['status'])));
                                        @endphp
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium {{ $statusColor }} capitalize">
                                            {{ $statusLabel }}
                                        </span>
                                    </td>
                                    <td class="py-2 px-2 text-center hidden lg:table-cell">
                                        <div class="flex items-center justify-center gap-2 text-xs text-gray-500">
                                            <span class="flex items-center gap-1" title="{{ __('admin.contracts') }}">
                                                <x-heroicon-o-document-text class="w-3 h-3"/>
                                                {{ $project['contracts_count'] }}
                                            </span>
                                            <span class="flex items-center gap-1" title="{{ __('admin.requests') }}">
                                                <x-heroicon-o-paper-airplane class="w-3 h-3"/>
                                                {{ $project['requests_count'] }}
                                            </span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-gray-500 dark:text-gray-400">
                                        {{ __('admin_extended.no_projects_found_period') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>