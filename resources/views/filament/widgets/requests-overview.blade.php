<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                    <div class="flex-shrink-0">
                        <div class="flex items-center justify-center w-8 h-8 bg-blue-100 rounded-lg dark:bg-blue-900">
                            <svg class="w-5 h-5 text-blue-600 dark:text-blue-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin_extended.requests_overview_performance') }}</h3>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin_extended.track_request_processing') }}</p>
                    </div>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($totalRequests) }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin_extended.total_requests') }}</p>
                </div>
            </div>
        </x-slot>

        <div class="space-y-6">
            <!-- Performance Indicators -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-gradient-to-r from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-blue-600 dark:text-blue-400">{{ __('admin_extended.requests_growth') }}</p>
                            <p class="text-2xl font-bold text-blue-900 dark:text-blue-100">
                                {{ $performanceIndicators['requestsGrowth'] > 0 ? '+' : '' }}{{ $performanceIndicators['requestsGrowth'] }}%
                            </p>
                            <p class="text-xs text-blue-600 dark:text-blue-400">{{ __('admin_extended.vs_previous_period') }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M3 3a1 1 0 000 2v8a2 2 0 002 2h2.586l-1.293 1.293a1 1 0 101.414 1.414L10 15.414l2.293 2.293a1 1 0 001.414-1.414L12.414 15H15a2 2 0 002-2V5a1 1 0 100-2H3zm11 4a1 1 0 10-2 0v4a1 1 0 102 0V7zm-3 1a1 1 0 10-2 0v3a1 1 0 102 0V8zM8 9a1 1 0 00-2 0v2a1 1 0 102 0V9z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-r from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-green-600 dark:text-green-400">{{ __('admin_extended.approvals_growth') }}</p>
                            <p class="text-2xl font-bold text-green-900 dark:text-green-100">
                                {{ $performanceIndicators['approvalsGrowth'] > 0 ? '+' : '' }}{{ $performanceIndicators['approvalsGrowth'] }}%
                            </p>
                            <p class="text-xs text-green-600 dark:text-green-400">{{ __('admin_extended.vs_previous_period') }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-r from-amber-50 to-amber-100 dark:from-amber-900/20 dark:to-amber-800/20 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-amber-600 dark:text-amber-400">{{ __('admin_extended.avg_processing_time') }}</p>
                            <p class="text-2xl font-bold text-amber-900 dark:text-amber-100">{{ $processingMetrics['avgProcessingTime'] }}</p>
                            <p class="text-xs text-amber-600 dark:text-amber-400">{{ __('admin_extended.days_unit') }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-amber-500 rounded-full flex items-center justify-center">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Distribution and Amount Stats -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Status Distribution -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M2 10a8 8 0 018-8v8h8a8 8 0 11-16 0z"></path>
                            <path d="M12 2.252A8.014 8.014 0 0117.748 8H12V2.252z"></path>
                        </svg>
                        {{ __('admin_extended.status_distribution') }}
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

                <!-- Amount Statistics -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"></path>
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.51-1.31c-.562-.649-1.413-1.076-2.353-1.253V5z" clip-rule="evenodd"></path>
                        </svg>
                        {{ __('admin_extended.financial_overview') }}
                    </h4>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.total_tax_amount') }}</span>
                            <span class="text-lg font-bold text-gray-900 dark:text-white">${{ number_format($amountStats['totalAmount']) }}</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.approved_tax_amount') }}</span>
                            <span class="text-lg font-bold text-green-600 dark:text-green-400">${{ number_format($amountStats['approvedAmount']) }}</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.average_tax_amount') }}</span>
                            <span class="text-lg font-bold text-gray-900 dark:text-white">${{ number_format($amountStats['avgAmount']) }}</span>
                        </div>
                        <div class="flex justify-between items-center p-3 bg-green-50 dark:bg-green-900/20 rounded-lg">
                            <span class="text-sm font-medium text-green-600 dark:text-green-400">{{ __('admin_extended.approval_rate') }}</span>
                            <span class="text-lg font-bold text-green-600 dark:text-green-400">{{ $amountStats['approvalRate'] }}%</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Processing Metrics and Recent Activity -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Processing Metrics -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M3 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm0 4a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        {{ __('admin_extended.processing_metrics') }}
                    </h4>
                    <div class="space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.completed_requests') }}</span>
                            <span class="text-xl font-bold text-blue-600 dark:text-blue-400">{{ number_format($processingMetrics['processedCount']) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.overdue_requests') }}</span>
                            <span class="text-xl font-bold text-red-600 dark:text-red-400">{{ number_format($processingMetrics['overdueCount']) }}</span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-400">{{ __('admin_extended.processing_time_avg') }}</span>
                            <span class="text-xl font-bold text-amber-600 dark:text-amber-400">{{ $processingMetrics['avgProcessingTime'] }} {{ __('admin_extended.days_unit') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg p-6">
                    <h4 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center">
                        <svg class="w-5 h-5 text-gray-500 mr-2" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-12a1 1 0 10-2 0v4a1 1 0 00.293.707l2.828 2.829a1 1 0 101.415-1.415L11 9.586V6z" clip-rule="evenodd"></path>
                        </svg>
                        {{ __('admin_extended.recent_activity') }}
                    </h4>
                    <div class="space-y-3">
                        @forelse($recentActivity as $activity)
                            <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                                <div class="flex items-center space-x-3">
                                    <div class="w-3 h-3 rounded-full" style="background-color: {{ $activity['color'] }}"></div>
                                    <div>
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ __('admin_extended.request_number') }}{{ $activity['id'] }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $activity['project_name'] }}</p>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white">${{ number_format($activity['amount']) }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $activity['created_at']->diffForHumans() }}</p>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin_extended.no_recent_activity') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
