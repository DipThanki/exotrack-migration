<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="flex-shrink-0">
                        <div class="flex items-center justify-center w-8 h-8 bg-purple-100 rounded-lg dark:bg-purple-900">
                            <svg class="w-5 h-5 text-purple-600 dark:text-purple-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin_extended.field_office_scheduling_management') }}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin_extended.monitor_fo_scheduling_performance') }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($totalSchedules) }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin_extended.total_schedules') }}</p>
                </div>
            </div>
        </x-slot>

        <div class="space-y-6">
            <!-- Performance Indicators -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gradient-to-r from-purple-50 to-purple-100 dark:from-purple-900/20 dark:to-purple-800/20 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-purple-600 dark:text-purple-400">{{ __('admin_extended.scheduling_growth') }}</p>
                            <p class="text-2xl font-bold text-purple-900 dark:text-purple-100">
                                {{ $performanceIndicators['schedulesGrowth'] > 0 ? '+' : '' }}{{ $performanceIndicators['schedulesGrowth'] }}%
                            </p>
                            <p class="text-xs text-purple-600 dark:text-purple-400">{{ __('admin_extended.vs_previous_period') }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-purple-500 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-r from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-green-600 dark:text-green-400">{{ __('admin_extended.completion_growth') }}</p>
                            <p class="text-2xl font-bold text-green-900 dark:text-green-100">
                                {{ $performanceIndicators['completionGrowth'] > 0 ? '+' : '' }}{{ $performanceIndicators['completionGrowth'] }}%
                            </p>
                            <p class="text-xs text-green-600 dark:text-green-400">{{ __('admin_extended.vs_previous_period') }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-blue-600 dark:text-blue-400">{{ __('admin_extended.completion_rate') }}</p>
                            <p class="text-2xl font-bold text-blue-900 dark:text-blue-100">{{ $foMetrics['completionRate'] }}%</p>
                            <p class="text-xs text-blue-600 dark:text-blue-400">{{ __('admin_extended.overall_performance') }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- FO Metrics and Status Distribution -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- FO Metrics -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                        </svg>
                        {{ __('admin_extended.field_office_metrics') }}
                    </h4>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.active_fo_sheets') }}</span>
                            <span class="text-lg font-bold text-blue-600 dark:text-blue-400">{{ number_format($foMetrics['uniqueFOs']) }}</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.completed_schedules') }}</span>
                            <span class="text-lg font-bold text-green-600 dark:text-green-400">{{ number_format($foMetrics['completedSchedules']) }}</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.pending_schedules') }}</span>
                            <span class="text-lg font-bold text-amber-600 dark:text-amber-400">{{ number_format($foMetrics['pendingSchedules']) }}</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                            <span class="text-sm font-medium text-purple-600 dark:text-purple-400">{{ __('admin_extended.schedules_with_requests') }}</span>
                            <span class="text-lg font-bold text-purple-600 dark:text-purple-400">{{ number_format($foMetrics['schedulesWithRequests']) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Status Distribution -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 10a8 8 0 018-8v8h8a8 8 0 11-16 0z"></path>
                            <path d="M12 2.252A8.014 8.014 0 0117.748 8H12V2.252z"></path>
                        </svg>
                        {{ __('admin_extended.schedule_status_distribution') }}
                    </h4>
                    <div class="space-y-3">
                        @forelse($statusDistribution as $status)
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $status['color'] }}"></div>
                                    <span class="text-sm font-medium text-gray-700 dark:text-gray-300 capitalize">{{ __('admin_extended.' . strtolower(str_replace(' ', '_', $status['status']))) }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-sm font-bold text-gray-900 dark:text-white">{{ $status['count'] }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 ml-1">({{ $status['percentage'] }}%)</span>
                                </div>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                <div class="h-2 rounded-full" style="background-color: {{ $status['color'] }}; width: {{ $status['percentage'] }}%"></div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin_extended.no_status_data_available') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Top Performing FOs and Recent Activity -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top Performing FOs -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                        </svg>
                        {{ __('admin_extended.top_performing_fos') }}
                    </h4>
                    <div class="space-y-3">
                        @forelse($topFOs as $fo)
                            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <div>
                                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ __('admin_extended.fo_label') }} {{ $fo['fo_number'] }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $fo['completed_schedules'] }}/{{ $fo['total_schedules'] }} {{ __('admin_extended.schedules') }}</p>
                                </div>
                                <div class="text-right">
                                    <span class="text-lg font-bold text-green-600 dark:text-green-400">{{ $fo['completion_rate'] }}%</span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('admin_extended.completion_rate_label') }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin_extended.no_fo_performance_data_available') }}</p>
                        @endforelse
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                        </svg>
                        {{ __('admin_extended.recent_scheduling_activity') }}
                    </h4>
                    <div class="space-y-3">
                        @forelse($recentActivity as $activity)
                            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <div class="flex items-center space-x-3">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $activity['color'] }}"></div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ __('admin_extended.schedule_number') }}{{ $activity['id'] }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('admin_extended.fo_label') }} {{ $activity['fo_sheet'] }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $activity['requests_count'] }} {{ __('admin_extended.requests') }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $activity['created_at']->diffForHumans() }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin_extended.no_recent_scheduling_activity') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
