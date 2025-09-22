<x-filament-panels::page>
    <div class="mb-6">
        <div class="flex justify-between items-start mb-2">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ __('admin.scheduling_sheet_fo') ?? 'SCHEDULING SHEET (FO)' }} #{{ $record->fo_number }}
                </h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('admin.last_updated') ?? 'Last updated' }}: {{ date('M d, Y', strtotime($record->updated_at)) }}
                </p>
            </div>
        </div>

        <!-- Status Pills -->
        <div class="flex flex-wrap gap-2 mt-4">
            <div class="flex items-center gap-1">
                @php
                    $statusColor = match($record->processing_status) {
                        'Sent to Secretariat' => '#f59e0b',
                        'Under Review' => '#3b82f6',
                        'Coordinator Final Validation' => '#8b5cf6',
                        'Ministerial Review' => '#6366f1',
                        'Approved' => '#10b981',
                        'Completed' => '#059669',
                        default => '#6b7280'
                    };
                @endphp
                <div class="w-2 h-2 rounded-full" style="background-color: {{ $statusColor }}"></div>
                <span class="text-xs text-gray-600 dark:text-gray-400">{{ $record->processing_status }}</span>
            </div>
            
            @if($record->processing_status === 'Ministerial Review')
                <!-- Sub-Status Progress Indicator -->
                <div class="flex items-center mt-4">
                    @php
                        $subStatuses = ['Fiscal Advisor Review', 'Chief of Staff Review', 'Minister of Finance Review'];
                        $currentSubStatus = $record->ministerial_sub_status;
                        $currentIndex = array_search($currentSubStatus, $subStatuses);
                    @endphp
                    
                    @foreach($subStatuses as $index => $status)
                        <div class="flex items-center">
                            <div class="flex items-center justify-center w-8 h-8 rounded-full text-xs font-semibold
                                {{ $index <= $currentIndex ? 'bg-primary-600 text-white' : 'bg-gray-200 text-gray-600' }}">
                                {{ $index + 1 }}
                            </div>
                            <span class="ml-2 text-sm font-medium 
                                {{ $index === $currentIndex ? 'text-primary-600' : 'text-gray-500' }}">
                                {{ $status }}
                            </span>
                            @if(!$loop->last)
                                <div class="mx-4 h-0.5 w-16 
                                    {{ $index < $currentIndex ? 'bg-primary-600' : 'bg-gray-200' }}"></div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- FO Information Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">{{ __('admin.fo_information') ?? 'FO Information' }}</h3>
        <div class="flex flex-wrap gap-6 fo-info-horizontal">
            <div class="flex-1 min-w-0">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.fo_number') ?? 'FO Number' }}:</span>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $record->fo_number }}</p>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.total_requests') ?? 'Total Requests' }}:</span>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $record->total_requests }}</p>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.prepared_by') ?? 'Prepared By' }}:</span>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $record->preparedBy->name ?? __('admin.unknown') ?? 'Unknown' }}</p>
            </div>
            <div class="flex-1 min-w-0">
                <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.submission_date') ?? 'Submission Date' }}:</span>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ date('M d, Y', strtotime($record->submission_date)) }}</p>
            </div>
        </div>
    </div>


    <!-- Request Details Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin.attached_requests') ?? 'Attached Requests' }}</h3>
            @if($record->processing_status === 'Ministerial Review' && $this->canReviewRequests())
                <div class="flex space-x-2">
                    <button 
                        wire:click="bulkApproveRequests"
                        class="inline-flex items-center px-3 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors"
                        style="background-color: #153b7c; color: white; border-color: #153b7c;"
                    >
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                        {{ __('admin.bulk_approve_all') ?? 'Bulk Approve All' }}
                    </button>
                </div>
            @endif
        </div>
        <!-- Currency-wise Totals Display -->
        @if(!empty($totals_by_currency))
            @php
                $supportedCurrencies = ['USD', 'CDF']; // Define supported currencies
                $displayCurrencies = array_intersect($supportedCurrencies, array_keys($totals_by_currency));
                if (empty($displayCurrencies)) {
                    $displayCurrencies = array_keys($totals_by_currency); // Fallback to all currencies if none match
                }
            @endphp
            
            <div class="mb-6">
                <div class="grid grid-cols-1 {{ count($displayCurrencies) > 1 ? 'lg:grid-cols-2' : '' }} gap-6">
                    @foreach($displayCurrencies as $currency)
                        @php $currencyTotals = $totals_by_currency[$currency]; @endphp
                        <div class="border rounded-lg p-5 {{ count($displayCurrencies) > 1 ? 'bg-gradient-to-r from-gray-50 to-gray-100 dark:from-gray-800 dark:to-gray-700' : 'bg-gray-50 dark:bg-gray-700' }}">
                            <!-- Currency Header -->
                            <div class="flex items-center justify-between mb-4">
                                <h4 class="text-lg font-bold text-gray-900 dark:text-white flex items-center">
                                    <div class="w-3 h-3 rounded-full mr-2 {{ $currency === 'USD' ? 'bg-green-500' : ($currency === 'CDF' ? 'bg-blue-500' : 'bg-gray-500') }}"></div>
                                    {{ $currency }} Totals
                                </h4>
                                <div class="text-right">
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ __('admin.grand_total') ?? 'Grand Total' }}</div>
                                    <div class="text-lg font-bold {{ $currency === 'USD' ? 'text-green-700 dark:text-green-400' : ($currency === 'CDF' ? 'text-blue-700 dark:text-blue-400' : 'text-gray-700 dark:text-gray-400') }}">{{ $currency }} {{ number_format($currencyTotals['total'], 2) }}</div>
                                </div>
                            </div>
                            
                            <!-- Custom Duties Breakdown Row -->
                            <div class="bg-white dark:bg-gray-800 p-3 rounded-lg border mb-4 shadow-sm">
                                <h5 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3 flex items-center">
                                    <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                    </svg>
                                    {{ __('admin.custom_duties_breakdown') ?? 'Custom Duties Breakdown' }}
                                </h5>
                                <div class="flex flex-wrap gap-2 duties-horizontal-layout">
                                    <div class="flex-1 min-w-0 bg-gray-50 dark:bg-gray-700 p-2 rounded border-l-4 border-gray-400 text-center">
                                    <div class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">{{ __('admin.tva') ?? 'TVA' }}</div>
                                        <div class="text-xs font-bold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($currencyTotals['tva'] ?? 0, 2) }}</div>
                                    </div>
                                    <div class="flex-1 min-w-0 bg-gray-50 dark:bg-gray-700 p-2 rounded border-l-4 border-gray-400 text-center">
                                    <div class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">{{ __('admin.tva_import') ?? 'TVA Import' }}</div>
                                        <div class="text-xs font-bold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($currencyTotals['tva_importation'] ?? 0, 2) }}</div>
                                    </div>
                                    <div class="flex-1 min-w-0 bg-gray-50 dark:bg-gray-700 p-2 rounded border-l-4 border-gray-400 text-center">
                                    <div class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">{{ __('admin.droits_de_douane') ?? 'Droits de douane' }}</div>
                                        <div class="text-xs font-bold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($currencyTotals['droits_douane'] ?? 0, 2) }}</div>
                                    </div>
                                    <div class="flex-1 min-w-0 bg-gray-50 dark:bg-gray-700 p-2 rounded border-l-4 border-gray-400 text-center">
                                    <div class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-1">{{ __('admin.taxes_dgrad') ?? 'Taxes DGRAD à l\'importation' }}</div>
                                        <div class="text-xs font-bold text-gray-900 dark:text-white">{{ $currency }} {{ number_format($currencyTotals['taxes_dgrad'] ?? 0, 2) }}</div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Authorities Totals Row -->
                            <div class="flex flex-wrap gap-3 authorities-horizontal-layout">
                                <div class="flex-1 min-w-0 bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-900/30 dark:to-blue-800/30 p-3 rounded-lg border border-blue-200 dark:border-blue-700 shadow-sm">
                                    <div class="flex items-center mb-2">
                                        <div class="w-2 h-2 bg-blue-500 rounded-full mr-2"></div>
                                    <div class="text-sm font-medium text-blue-700 dark:text-blue-400">{{ __('admin.dgi_total') ?? 'DGI Total' }}</div>
                                    </div>
                                    <div class="text-lg font-bold text-blue-800 dark:text-blue-300 mb-2">{{ $currency }} {{ number_format($currencyTotals['dgi_total'], 2) }}</div>
                                    <div class="text-xs text-blue-600 dark:text-blue-400 bg-blue-100 dark:bg-blue-900/50 p-2 rounded">
                                    <span class="font-medium">{{ __('admin.includes') ?? 'Includes' }}:</span><br>
                                        TVA: {{ $currency }} {{ number_format($currencyTotals['tva'] ?? 0, 2) }}<br>
                                        TVA Import: {{ $currency }} {{ number_format($currencyTotals['tva_importation'] ?? 0, 2) }}
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0 bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/30 dark:to-green-800/30 p-3 rounded-lg border border-green-200 dark:border-green-700 shadow-sm">
                                    <div class="flex items-center mb-2">
                                        <div class="w-2 h-2 bg-green-500 rounded-full mr-2"></div>
                                    <div class="text-sm font-medium text-green-700 dark:text-green-400">{{ __('admin.dgda_total') ?? 'DGDA Total' }}</div>
                                    </div>
                                    <div class="text-lg font-bold text-green-800 dark:text-green-300 mb-2">{{ $currency }} {{ number_format($currencyTotals['dgda_total'], 2) }}</div>
                                    <div class="text-xs text-green-600 dark:text-green-400 bg-green-100 dark:bg-green-900/50 p-2 rounded">
                                    <span class="font-medium">{{ __('admin.includes') ?? 'Includes' }}:</span><br>
                                        {{ __('admin.droits_de_douane') ?? 'Droits de douane' }}: {{ $currency }} {{ number_format($currencyTotals['droits_douane'] ?? 0, 2) }}
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0 bg-gradient-to-br from-purple-50 to-purple-100 dark:from-purple-900/30 dark:to-purple-800/30 p-3 rounded-lg border border-purple-200 dark:border-purple-700 shadow-sm">
                                    <div class="flex items-center mb-2">
                                        <div class="w-2 h-2 bg-purple-500 rounded-full mr-2"></div>
                                    <div class="text-sm font-medium text-purple-700 dark:text-purple-400">{{ __('admin.dgrad_total') ?? 'DGRAD Total' }}</div>
                                    </div>
                                    <div class="text-lg font-bold text-purple-800 dark:text-purple-300 mb-2">{{ $currency }} {{ number_format($currencyTotals['dgrad_total'], 2) }}</div>
                                    <div class="text-xs text-purple-600 dark:text-purple-400 bg-purple-100 dark:bg-purple-900/50 p-2 rounded">
                                    <span class="font-medium">{{ __('admin.includes') ?? 'Includes' }}:</span><br>
                                        {{ __('admin.taxes_dgrad') ?? 'Taxes DGRAD à l\'importation' }}: {{ $currency }} {{ number_format($currencyTotals['taxes_dgrad'] ?? 0, 2) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                
                <!-- Multi-Currency Summary (if more than one currency) -->
                @if(count($displayCurrencies) > 1)
                    <div class="mt-6 bg-gradient-to-r from-indigo-50 to-purple-50 dark:from-indigo-900/20 dark:to-purple-900/20 p-5 rounded-lg border border-indigo-200 dark:border-indigo-700">
                        <h5 class="text-lg font-semibold text-indigo-800 dark:text-indigo-300 mb-3 flex items-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1"></path>
                            </svg>
                            Multi-Currency Summary
                        </h5>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            @foreach($displayCurrencies as $currency)
                                <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border shadow-sm">
                                    <div class="text-center">
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">{{ $currency }} Grand Total</div>
                                        <div class="text-lg font-bold {{ $currency === 'USD' ? 'text-green-600' : ($currency === 'CDF' ? 'text-blue-600' : 'text-gray-600') }}">{{ $currency }} {{ number_format($totals_by_currency[$currency]['total'], 2) }}</div>
                                        <div class="text-xs text-gray-400 mt-1">{{ $totals_by_currency[$currency]['total'] > 0 ? 'Active' : 'No Amount' }}</div>
                                    </div>
                                </div>
                            @endforeach
                            <div class="bg-gradient-to-r from-gray-100 to-gray-200 dark:from-gray-700 dark:to-gray-600 p-4 rounded-lg border">
                                <div class="text-center">
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mb-1">Total Requests</div>
                                    <div class="text-lg font-bold text-gray-700 dark:text-gray-300">{{ $record->total_requests }}</div>
                                    <div class="text-xs text-gray-400 mt-1">All Currencies</div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @else
            <!-- No Data State -->
            <div class="mb-6">
                <div class="bg-gray-50 dark:bg-gray-700 border rounded-lg p-8 text-center">
                    <svg class="w-12 h-12 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2-2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                    </svg>
                    <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Financial Data Available</h4>
                    <p class="text-gray-500 dark:text-gray-400">This FO does not contain any requests with financial amounts yet.</p>
                </div>
            </div>
        @endif
        
        <!-- Detailed Requests Table -->
        <div class="overflow-x-auto mt-6">
            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300 border">
                <thead class="bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-white">
                    <tr>
                        <th class="p-3 text-left font-medium">#</th>
                        <th class="p-3 text-left font-medium">{{ __('admin.request_id') ?? 'Request ID' }}</th>
                        <th class="p-3 text-left font-medium">{{ __('admin.applicant_name') ?? 'Applicant Name' }}</th>
                        <th class="p-3 text-left font-medium">{{ __('admin.submission_date') ?? 'Submission Date' }}</th>
                        <th class="p-3 text-left font-medium">{{ __('admin.dgi_amount') ?? 'DGI Amount' }}</th>
                        <th class="p-3 text-left font-medium">{{ __('admin.dgda_amount') ?? 'DGDA Amount' }}</th>
                        <th class="p-3 text-left font-medium">{{ __('admin.dgrad_amount') ?? 'DGRAD Amount' }}</th>
                        <th class="p-3 text-left font-medium">{{ __('admin.total_amount') ?? 'Total Amount' }}</th>
                        @if($record->processing_status === 'Ministerial Review')
                            <th class="p-3 text-left font-medium">{{ __('admin.review_status') ?? 'Review Status' }}</th>
                            <th class="p-3 text-left font-medium">{{ __('admin.actions') ?? 'Actions' }}</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @if($requests->count() > 0)
                        @foreach($requests as $index => $request)
                            @php
                                // Calculate amounts using only approved entities grouped by authorities
                                $approvedEntities = $request->entities->where('status', 'approved');
                                
                                // DGI Total (TVA + TVA à l'importation)
                                $dgiAmount = $approvedEntities->whereIn('custom_duties', ['TVA', 'TVA à l\'importation'])
                                    ->sum(fn($entity) => $entity->tax_amount ?: 0);
                                
                                // DGDA Total (Droits de douane)
                                $dgdaAmount = $approvedEntities->where('custom_duties', 'Droits de douane')
                                    ->sum(fn($entity) => $entity->tax_amount ?: 0);
                                
                                // DGRAD Total (Taxes DGRAD à l'importation)
                                $dgradAmount = $approvedEntities->where('custom_duties', 'Taxes DGRAD à l\'importation')
                                    ->sum(fn($entity) => $entity->tax_amount ?: 0);
                                
                                $totalAmount = $dgiAmount + $dgdaAmount + $dgradAmount;
                                
                                // Get current approval status for this request
                                $currentApproval = null;
                                $reviewStatus = 'pending';
                                $reviewStatusLabel = 'Pending';
                                $reviewStatusColor = 'yellow';
                                
                                if ($record->processing_status === 'Ministerial Review') {
                                    // For Super Admin, get reviewer type based on current sub-status
                                    if (auth()->user()->hasRole(['Super Admin'])) {
                                        $reviewerType = match($record->ministerial_sub_status) {
                                            'Fiscal Advisor Review' => 'fiscal_advisor',
                                            'Chief of Staff Review' => 'chief_of_staff',
                                            'Minister of Finance Review' => 'minister_of_finance',
                                            default => null
                                        };
                                    } else {
                                        $reviewerType = match(true) {
                                            auth()->user()->hasRole(['Fiscal Advisor']) => 'fiscal_advisor',
                                            auth()->user()->hasRole(['Chief of Staff']) => 'chief_of_staff', 
                                            auth()->user()->hasRole(['Minister of Finance']) => 'minister_of_finance',
                                            default => null
                                        };
                                    }
                                    
                                    if ($reviewerType) {
                                        $currentApproval = $request->ministerialApprovals()->where('reviewer_type', $reviewerType)->first();
                                        if ($currentApproval) {
                                            $reviewStatus = $currentApproval->status;
                                            $reviewStatusLabel = ucfirst($currentApproval->status);
                                            $reviewStatusColor = match($currentApproval->status) {
                                                'approved' => 'green',
                                                'rejected' => 'red',
                                                default => 'yellow'
                                            };
                                        }
                                    }
                                }
                            @endphp
                            <tr class="border-b hover:bg-gray-50 dark:hover:bg-gray-700">
                                <td class="p-3 cursor-pointer" onclick="window.open('{{ route('filament.admin.resources.requests.request-details', ['record' => $request->id]) }}', '_blank')">{{ $index + 1 }}</td>
                                <td class="p-3 text-blue-600 font-medium hover:underline cursor-pointer" onclick="window.open('{{ route('filament.admin.resources.requests.request-details', ['record' => $request->id]) }}', '_blank')">{{ $request->request_unique_number }}</td>
                                <td class="p-3 cursor-pointer" onclick="window.open('{{ route('filament.admin.resources.requests.request-details', ['record' => $request->id]) }}', '_blank')">{{ $request->user->name ?? 'N/A' }}</td>
                                <td class="p-3 cursor-pointer" onclick="window.open('{{ route('filament.admin.resources.requests.request-details', ['record' => $request->id]) }}', '_blank')">{{ $request->created_at->format('M d, Y') }}</td>
                                <td class="p-3 cursor-pointer" onclick="window.open('{{ route('filament.admin.resources.requests.request-details', ['record' => $request->id]) }}', '_blank')">{{ $request->project->currency ?? 'DZD' }} {{ number_format($dgiAmount, 2) }}</td>
                                <td class="p-3 cursor-pointer" onclick="window.open('{{ route('filament.admin.resources.requests.request-details', ['record' => $request->id]) }}', '_blank')">{{ $request->project->currency ?? 'DZD' }} {{ number_format($dgdaAmount, 2) }}</td>
                                <td class="p-3 cursor-pointer" onclick="window.open('{{ route('filament.admin.resources.requests.request-details', ['record' => $request->id]) }}', '_blank')">{{ $request->project->currency ?? 'DZD' }} {{ number_format($dgradAmount, 2) }}</td>
                                <td class="p-3 font-semibold cursor-pointer" onclick="window.open('{{ route('filament.admin.resources.requests.request-details', ['record' => $request->id]) }}', '_blank')">{{ $request->project->currency ?? 'DZD' }} {{ number_format($totalAmount, 2) }}</td>
                                @if($record->processing_status === 'Ministerial Review')
                                    <td class="p-3">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-{{ $reviewStatusColor }}-100 text-{{ $reviewStatusColor }}-800">
                                            {{ $reviewStatusLabel }}
                                        </span>
                                    </td>
                                    <td class="p-3">
                                        @php
                                            $canReview = $this->canReviewRequests();
                                        @endphp
                                        @if($canReview && $reviewStatus === 'pending')
                                            <div class="flex space-x-2">
                                                <button 
                                                    wire:click="approveRequest('{{ $request->id }}')"
                                                    class="text-xs px-2 py-1 bg-green-600 dark:text-white rounded hover:bg-green-700 transition-colors"
                                                    style=""
                                                    wire:loading.attr="disabled"
                                                    wire:target="approveRequest"
                                                >
                                                    <span wire:loading.remove wire:target="approveRequest">{{ __('admin.approve') ?? 'Approve' }}</span>
                                                    <span wire:loading wire:target="approveRequest">{{ __('admin.processing') ?? 'Processing...' }}</span>
                                                </button>
                                                <button 
                                                    wire:click="openRejectionModal('{{ $request->id }}')"
                                                    class="text-xs px-2 py-1 bg-red-600 dark:text-white rounded hover:bg-red-700 transition-colors"
                                                    style=""
                                                    wire:loading.attr="disabled"
                                                    wire:target="openRejectionModal"
                                                >
                                                    <span wire:loading.remove wire:target="openRejectionModal">{{ __('admin.reject') ?? 'Reject' }}</span>
                                                    <span wire:loading wire:target="openRejectionModal">{{ __('admin.opening') ?? 'Opening...' }}</span>
                                                </button>
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">{{ __('admin.no_actions') ?? 'No actions' }}</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                        <!-- Total Rows by Currency -->
                        @if(!empty($totals_by_currency))
                            @foreach($totals_by_currency as $currency => $currencyTotals)
                                <tr class="border-t-2 bg-gray-50 dark:bg-gray-700">
                                    <td colspan="7" class="text-right font-bold p-3">{{ $currency }} {{ __('admin.total') ?? 'Total' }}:</td>
                                    <td class="font-bold p-3">{{ $currency }} {{ number_format($currencyTotals['total'], 2) }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr class="border-t-2 bg-gray-50 dark:bg-gray-700">
                                <td colspan="7" class="text-right font-bold p-3">{{ __('admin.total') ?? 'Total' }}:</td>
                                <td class="font-bold p-3">DZD {{ number_format(0, 2) }}</td>
                            </tr>
                        @endif
                    @else
                        <tr>
                            <td colspan="7" class="text-center p-3">{{ __('admin.no_requests_found') ?? 'No requests found' }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    {{-- FO PDF Section hidden - users can download PDF from header button --}}

    <!-- Explanatory Notes Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6" id="explanatory_notes">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin.explanatory_notes') ?? 'Explanatory Notes' }}</h3>
        </div>
        
        @php
            $user = auth()->user();
            $canEditNotes = $user->hasRole(['Super Admin', 'Secretariat']);
            $canViewFO = $user->hasRole(['Super Admin', 'DTMF Delegation', 'Secretariat', 'Coordinator']);
            $canSendToMinisterial = $user->hasRole(['Super Admin', 'Coordinator']) && $record->processing_status === 'Coordinator Final Validation';
        @endphp
        
        @if($canViewFO)
            @if($canEditNotes && empty($record->notes))
                <div class="mb-4" x-data="{ noteText: @entangle('notes'), isLoading: false }" wire:loading.class="opacity-50">
                    <label class="block text-sm font-medium text-gray-700 dark:text-white mb-2">{{ __('admin.add_explanatory_note') ?? 'Add Explanatory Note' }}</label>
                    <textarea 
                        wire:model.defer="notes"
                        x-model="noteText"
                        class="w-full p-3 border border-gray-300 dark:border-gray-600 rounded-lg resize-none bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        rows="4"
                        placeholder="{{ __('admin.type_explanatory_notes_placeholder') ?? 'Type explanatory notes here for this FO scheduling sheet...' }}"
                        :disabled="isLoading"
                    >{{ $record->notes }}</textarea>
                </div>
                <div class="flex justify-end items-center gap-2">
                    <button 
                        wire:click="saveNotes" 
                        type="button"
                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-600"
                        style="background-color: #153b7c; color: #fff;"
                        x-data="{ isLoading: false }"
                        x-on:click="isLoading = true"
                        wire:loading.attr="disabled"
                        :disabled="isLoading"
                    >
                        <!-- Loading Spinner -->
                        <svg wire:loading wire:target="saveNotes" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        
                        <!-- Default Icon -->
                        <svg wire:loading.remove wire:target="saveNotes" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                        </svg>
                        
                        <span wire:loading.remove wire:target="saveNotes">{{ __('admin.save_notes') ?? 'Save Notes' }}</span>
                        <span wire:loading wire:target="saveNotes">{{ __('admin.saving') ?? 'Saving...' }}</span>
                    </button>
                </div>
            @elseif($canEditNotes && !empty($record->notes))
                <!-- Read-only view when notes exist -->
                <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                    <h4 class="text-sm font-medium text-blue-800 dark:text-blue-300 mb-2 flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        {{ __('admin.explanatory_notes_read_only') ?? 'Explanatory Notes (Read-Only)' }}
                    </h4>
                    <p class="text-sm text-blue-700 dark:text-blue-400 whitespace-pre-wrap leading-relaxed">{{ $record->notes }}</p>
                    <div class="mt-3 text-xs text-blue-600 dark:text-blue-400 opacity-75">
                        <svg class="w-3 h-3 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        {{ __('admin.notes_saved_cannot_modify_status_updated') ?? 'Notes have been saved and cannot be modified. Status updated to "Coordinator Final Validation".' }}
                    </div>
                </div>
            @else
                <div class="p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    @if($record->notes)
                        <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">{{ __('admin.current_notes') ?? 'Current Notes' }}:</h4>
                        <p class="text-sm text-gray-600 dark:text-gray-400 whitespace-pre-wrap">{{ $record->notes }}</p>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 italic">{{ __('admin.no_explanatory_notes_added') ?? 'No explanatory notes have been added yet.' }}</p>
                    @endif
                </div>
            @endif
        @else
            <div class="p-4 bg-red-50 dark:bg-red-900/20 rounded-lg border border-red-200 dark:border-red-800">
                <p class="text-sm text-red-600 dark:text-red-400">{{ __('admin.no_permission_view_fo_scheduling_sheet') ?? 'You do not have permission to view this FO scheduling sheet.' }}</p>
            </div>
        @endif
    </div>

    <!-- Coordinator Final Validation Section -->
    @if($canSendToMinisterial)
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6" id="coordinator_validation">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin.coordinator_final_validation') ?? 'Coordinator Final Validation' }}</h3>
        </div>
        
        <div class="p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg border border-purple-200 dark:border-purple-800">
            <div class="flex items-center mb-4">
                <svg class="w-6 h-6 mr-3 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h4 class="text-lg font-semibold text-purple-800 dark:text-purple-300">{{ __('admin.ready_for_ministerial_review') ?? 'Ready for Ministerial Review' }}</h4>
            </div>
            
            <p class="text-sm text-purple-700 dark:text-purple-400 mb-4 leading-relaxed">
                {{ __('admin.fo_reviewed_ready_description') ?? 'This FO scheduling sheet has been reviewed and contains all necessary explanatory notes. As the coordinator, you can now send this FO along with all its associated requests to the Minister for final review and approval.' }}
            </p>
            
            <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-purple-300 dark:border-purple-600 mb-4">
                <h5 class="text-sm font-semibold text-gray-800 dark:text-gray-200 mb-2">{{ __('admin.fo_summary_label') ?? 'FO Summary:' }}</h5>
                <ul class="text-sm text-gray-600 dark:text-gray-400 space-y-1">
                    <li><strong>{{ __('admin.fo_number_label') ?? 'FO Number:' }}</strong> {{ $record->fo_number }}</li>
                    <li><strong>{{ __('admin.total_requests_label') ?? 'Total Requests:' }}</strong> {{ $record->total_requests }}</li>
                    <li><strong>{{ __('admin.total_amount_label') ?? 'Total Amount:' }}</strong>
                        @if(!empty($totals_by_currency))
                            @foreach($totals_by_currency as $currency => $currencyTotals)
                                {{ $currency }} {{ number_format($currencyTotals['total'], 2) }}{{ !$loop->last ? ', ' : '' }}
                            @endforeach
                        @else
                            DZD 0.00
                        @endif
                    </li>
                    <li><strong>{{ __('admin.current_status_label') ?? 'Current Status:' }}</strong> {{ $record->processing_status }}</li>
                </ul>
            </div>
            
            <div class="flex justify-end">
                <button 
                    wire:click="sendToMinisterialReview" 
                    type="button"
                    class="fi-btn relative inline-flex items-center justify-center font-semibold outline-none transition duration-75 focus-visible:ring-2 rounded-lg gap-1.5 px-4 py-2 text-sm text-white shadow-sm disabled:pointer-events-none disabled:opacity-70 whitespace-nowrap"
                    style="background-color: #153b7c; border-color: #153b7c; min-width: max-content;"
                    onmouseover="this.style.backgroundColor='#0f2c5c'" 
                    onmouseout="this.style.backgroundColor='#153b7c'"
                    wire:loading.attr="disabled"
                    wire:target="sendToMinisterialReview"
                >
                    <!-- Loading Spinner -->
                    <svg wire:loading wire:target="sendToMinisterialReview" class="fi-btn-icon animate-spin h-5 w-5 text-white transition duration-75" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    
                    <!-- Default Icon -->
                    <svg wire:loading.remove wire:target="sendToMinisterialReview" class="fi-btn-icon h-5 w-5 text-white transition duration-75" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                    </svg>
                    
                    <span class="fi-btn-label" wire:loading.remove wire:target="sendToMinisterialReview">{{ __('admin.send_to_ministerial_review') ?? 'Send to Ministerial Review' }}</span>
                    <span class="fi-btn-label" wire:loading wire:target="sendToMinisterialReview">{{ __('admin.sending') ?? 'Sending...' }}</span>
                </button>
            </div>
        </div>
    </div>
    @endif

    <!-- Signatures Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">{{ __('admin.signatures') ?? 'Signatures' }}</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="text-center">
                <div class="border-b border-gray-300 mb-2 pb-8"></div>
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 uppercase tracking-wide">{{ __('admin.prepared_by_uppercase') ?? 'PREPARED BY' }}</h4>
                <p class="text-gray-600 dark:text-gray-400">{{ __('admin.dtmf_delegate') ?? 'DTMF Delegate' }}</p>
            </div>
            <div class="text-center">
                <div class="border-b border-gray-300 mb-2 pb-8"></div>
                <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300 uppercase tracking-wide">{{ __('admin.reviewed_by_uppercase') ?? 'REVIEWED BY' }}</h4>
                <p class="text-gray-600 dark:text-gray-400">{{ __('admin.tax_unit_coordinator') ?? 'Tax Unit Coordinator' }}</p>
            </div>
        </div>
    </div>

    <style>
        .bg-white.dark\:bg-gray-800 {
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        }
        
        /* Force horizontal layout for custom duties */
        .duties-horizontal-layout {
            display: flex !important;
            flex-wrap: nowrap !important;
            gap: 0.5rem !important;
        }
        
        .duties-horizontal-layout > div {
            flex: 1 1 0px !important;
            min-width: 0 !important;
            max-width: none !important;
        }
        
        /* Force horizontal layout for FO Information */
        .fo-info-horizontal {
            display: flex !important;
            flex-wrap: nowrap !important;
            gap: 1.5rem !important;
        }
        
        .fo-info-horizontal > div {
            flex: 1 1 0px !important;
            min-width: 0 !important;
            max-width: none !important;
        }
        
        /* Force horizontal layout for authorities totals */
        .authorities-horizontal-layout {
            display: flex !important;
            flex-wrap: nowrap !important;
            gap: 0.75rem !important;
        }
        
        .authorities-horizontal-layout > div {
            flex: 1 1 0px !important;
            min-width: 0 !important;
            max-width: none !important;
        }
        
table tbody tr {
            transition: background-color 0.2s ease !important;
        }

        table tbody tr:hover {
            background-color: transparent !important;
        }
        
        .cursor-pointer:hover .text-blue-600 {
            text-decoration: underline;
        }
        
        /* Force button text to stay on single line */
        .fi-btn .fi-btn-label {
            white-space: nowrap !important;
            text-overflow: ellipsis;
            overflow: hidden;
        }
        
        @media print {
            .bg-white.dark\:bg-gray-800 {
                box-shadow: none;
            }
        }
        
        /* Ensure horizontal layout even on smaller screens */
        @media (max-width: 640px) {
            .duties-horizontal-layout {
                flex-wrap: nowrap !important;
            }
            
            .duties-horizontal-layout > div {
                min-width: 80px !important;
                font-size: 0.7rem !important;
            }
        }
    </style>

    <!-- Rejection Modal -->
    @if($showRejectionModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" style="backdrop-filter: blur(4px);">
            <div class="flex items-center justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <!-- Background overlay -->
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" wire:click="closeRejectionModal"></div>
                
                <!-- Modal panel -->
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                                <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900 mb-4">
                                    {{ __('admin.reject_request') ?? 'Reject Request' }}
                                </h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-500 mb-4">
                                        {{ __('admin.provide_rejection_reason') ?? 'Please provide a reason for rejecting this request. This comment will be saved to the request history.' }}
                                    </p>
                                    <textarea 
                                        wire:model="rejectionComment"
                                        class="w-full p-3 border border-gray-300 rounded-lg resize-none focus:ring-2 focus:ring-red-500 focus:border-red-500"
                                        rows="4"
                                        placeholder="{{ __('admin.enter_rejection_reason_placeholder') ?? 'Enter rejection reason...' }}"
                                    ></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button 
                            wire:click="submitRejection"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
                        >
                            {{ __('admin.reject_request') ?? 'Reject Request' }}
                        </button>
                        <button 
                            wire:click="closeRejectionModal"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm"
                        >
                            {{ __('admin.cancel') ?? 'Cancel' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif


</x-filament-panels::page>
