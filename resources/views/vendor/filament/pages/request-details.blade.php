<x-filament-panels::page>
    <!-- Header Section -->
    <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6 mb-6">
        <div class="flex justify-between items-start mb-4">
            <div>
                <h1 class="text-xl font-semibold text-gray-900 dark:text-white mb-2">
                    {{ __('admin.project_details') }} #{{ $request->request_unique_number }}
                </h1>
                <div class="flex items-center gap-4 text-sm text-gray-600 dark:text-gray-400">
                    <span>{{ __('admin.last_updated') }}: {{ date('M d, Y', strtotime($request->updated_at)) }}</span>
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-2">
                            @php
                                // Use cached methods to avoid extra database queries
                                $statusColor = $request->getCachedStageColor($cachedLatestTrack ?? null);
                                $subStatus = $request->getCachedSubStatus($cachedLatestTrack ?? null) ?? $request->sub_status ?? 'pending';
                            @endphp
                            <div class="w-2 h-2 rounded-full" style="background-color: {{ $statusColor }}"></div>
                            @php
                                // Translate current status/stage
                                $currentStageKey = strtolower(str_replace([' ', '-'], '_', $request->current_status ?? ''));
                                $translatedStage = __('admin.' . $currentStageKey);
                                $displayStage = $translatedStage !== 'admin.' . $currentStageKey ? $translatedStage : $request->current_status;
                            @endphp
                            <span class="font-medium">{{ $displayStage }}</span>
                        </div>
                        
                        @if($subStatus)
                            @php
                                // Format sub_status for display with translation
                                $subStatusDisplay = match($subStatus) {
                                    'rejected' => __('admin.rejected'),
                                    'in_progress' => __('admin.in_progress'), 
                                    'completed' => __('admin.completed'),
                                    'request_info' => __('admin.hold'),
                                    'approve' => __('admin.approved'),
                                    'reject' => __('admin.rejected'),
                                    'pending' => __('admin.pending'),
                                    'process' => __('admin.process'),
                                    default => ucfirst(str_replace('_', ' ', $subStatus))
                                };
                                
                                // Set tag colors based on sub_status
                                $tagColors = match($subStatus) {
                                    'in_progress' => 'bg-blue-100 text-blue-800 border-blue-200',
                                    'request_info', 'hold' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                    'completed', 'approve' => 'bg-green-100 text-green-800 border-green-200',
                                    'rejected', 'reject' => 'bg-red-100 text-red-800 border-red-200',
                                    default => 'bg-gray-100 text-gray-800 border-gray-200'
                                };
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $tagColors }}">
                                {{ $subStatusDisplay }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
            {{-- Action buttons hidden - all actions are now managed in the comment section below --}}
            {{--
            <div class="flex gap-2">
                @php
                    $flow = config('request-flow.flow');
                    $current = $request->current_status ?? 'Draft';
                    $step = $flow[$current] ?? null;
                @endphp
                @if($step && (auth()->user()->hasRole($step['role']) || auth()->user()->hasRole('Super Admin')))
                    <x-filament::button size="sm" wire:click="handleRequestAction">
                        {{ $step['button'] }}
                    </x-filament::button>
                    <x-filament::button size="sm" color="danger" wire:click="rejectRequest">
                        {{ __('admin.reject') }}
                    </x-filament::button>
                    <x-filament::button size="sm" wire:click="processAction">
                        {{ __('admin.send') }}
                    </x-filament::button>
                @endif
            </div>
            --}}
        </div>

        <!-- {{ __('admin.review_progress') }} Bar -->
        @php
            $flow = config('request-flow.flow');
            $steps = array_keys($flow);
            $currentStatus = $request->current_status ?? null;
            $currentIndex = array_search($currentStatus, $steps);
            if($currentStatus == 'Completed') {
                $currentIndex = count($steps);
            }
        @endphp

        <div class="mt-6">
            <div class="flex items-center justify-between mb-2">
                <span class="font-medium text-gray-600">{{ __('admin.review_progress') }}</span>
                @if($currentStatus === 'Approved' || $currentStatus === 'Completed')
                    <span class="font-medium text-gray-600">{{ count($steps) }}/{{ count($steps) }}</span>
                @else
                    <span class="font-medium text-gray-600">{{ $currentIndex !== false ? $currentIndex + 1 : 0 }}/{{ count($steps) }}</span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-4">
                @foreach($steps as $index => $label)
                    <div class="flex items-center gap-2">
                        @php
                            // If request is approved, show all stages as completed (green)
                            if ($currentStatus === 'Approved') {
                                $circleClass = 'bg-[#00c951] text-black'; // All completed - green
                                $circleContent = '✓';
                                $style = 'margin-right: 10px; background-color: #00c951 !important;';
                            }
                            // Normal logic for non-approved requests
                            elseif ($index < $currentIndex) {
                                $circleClass = 'bg-[#00c951] text-black'; // Completed - green
                                $circleContent = '✓';
                                $style = 'margin-right: 10px; background-color: #00c951 !important;';
                            } elseif ($index === $currentIndex) {
                                $circleClass = 'bg-[#2b7fff] text-black'; // Active - blue
                                $circleContent = $index + 1;
                                $style = 'margin-right: 10px; background-color: #2b7fff !important;';
                            } else {
                                $circleClass = 'bg-gray-300 text-black'; // Pending - gray
                                $circleContent = $index + 1;
                                $style = 'margin-right: 10px; background-color: #gray !important;';
                            }
                        @endphp
                        <div class="w-6 h-6 rounded-full text-xs flex items-center justify-center {{ $circleClass }}" style="{{ $style }}">
                            {{ $circleContent }}
                        </div>
                        @php
                            // Translate workflow step label
                            $stepLabelKey = strtolower(str_replace([' ', '-'], '_', $label));
                            $translatedLabel = __('admin.' . $stepLabelKey);
                            $displayLabel = $translatedLabel !== 'admin.' . $stepLabelKey ? $translatedLabel : $label;
                        @endphp
                        <span class="text-sm {{ ($currentStatus === 'Approved') || ($index <= $currentIndex) ? 'text-gray-700' : 'text-gray-500' }}">{{ $displayLabel }}</span>
                    </div>

                    @if (!$loop->last)
                        <div class="text-gray-400">→</div>
                    @endif
                @endforeach
            </div>
        </div>


    </div>

    <!-- Project and Contract Info Section -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        <!-- Project Info -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">{{ __('admin.project_info') }}</h3>
            <div class="space-y-3">
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.project_name') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $request->project->name }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.project_id') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">#{{ $request->project->id }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.amount') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $request->project->amount }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.project_ref') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $request->project->reference }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.project_begin_date') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ date('M d, Y', strtotime($request->project->begin_date)) }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.description') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{!! $request->project->description !!}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.document') }}:</span>
                    @if($request->project->all_files->count() > 0)
                        <div class="space-y-1 mt-1">
                            @foreach($request->project->all_files as $file)
                                    <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                        <div class="flex-1 min-w-0 pr-3">
                                            <p class="text-sm text-gray-900 dark:text-white truncate">{{ $file->original_name }}</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <a href="{{ $file->file }}" target="_blank" class="inline-flex items-center gap-2 bg-blue-100 hover:bg-blue-200 text-blue-800 dark:bg-blue-500 dark:hover:bg-blue-600 dark:text-white px-4 py-2 rounded-lg text-sm font-medium border border-blue-200 dark:border-blue-400 shadow-sm hover:shadow transition-all duration-200">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 616 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                                {{ __('admin.view') }}
                                            </a>
                                        </div>
                                    </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('admin.no_documents_uploaded') }}</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Contract Info -->
        <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">{{ __('admin.contract_info') }}</h3>
            <div class="space-y-3">
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.contract_id') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">#{{ $request->contract->id }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.contract_name') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $request->contract->name ?? 'N/A' }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.contract_reference') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $request->contract->reference ?? 'N/A' }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.signed_by') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $request->contract->signed_by }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.organization') }}:</span>
                    <p class="text-sm text-gray-900 dark:text-white mt-1">{{ $request->contract->organization }}</p>
                </div>
                <div>
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('admin.document') }}:</span>
                    @if($request->contract->all_files)
                        <div class="space-y-1 mt-1">
                            @foreach($request->contract->all_files as $document)
                                <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                    <div class="flex-1 min-w-0 pr-3">
                                        <p class="text-sm text-gray-900 dark:text-white truncate">{{ $document->original_name }}</p>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <a href="{{ $document->file }}" target="_blank" class="inline-flex items-center gap-2 bg-blue-100 hover:bg-blue-200 text-blue-800 dark:bg-blue-500 dark:hover:bg-blue-600 dark:text-white px-4 py-2 rounded-lg text-sm font-medium border border-blue-200 dark:border-blue-400 shadow-sm hover:shadow transition-all duration-200">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 616 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            {{ __('admin.view') }}
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('admin.no_documents_uploaded') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- {{ __('admin.address') }} Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">{{ __('admin.address') }}</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm rounded-lg">
                <thead>
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="text-left py-2 font-medium text-gray-500">#</th>
                        <th class="text-left py-2 font-medium text-gray-500">{{ __('admin.country') }}</th>
                        <th class="text-left py-2 font-medium text-gray-500">{{ __('admin.providence') }}</th>
                        <th class="text-left py-2 font-medium text-gray-500">{{ __('admin.city') }}</th>
                        <th class="text-left py-2 font-medium text-gray-500">{{ __('admin.municipality') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @if($request->addresses->count() > 0)
                        @foreach($request->addresses as $index => $address)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-2">{{ $index + 1 }}</td>
                            <td class="py-2">{{ $address->country ?? 'N/A' }}</td>
                            <td class="py-2">{{ $address->providence ?? 'N/A' }}</td>
                            <td class="py-2">{{ $address->city ?? 'N/A' }}</td>
                            <td class="py-2">{{ $address->municipality ?? 'N/A' }}</td>
                        </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="5" class="text-center py-4 text-gray-500 dark:text-gray-400">
                                {{ __('admin.no_addresses_found') ?? 'No addresses found' }}
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    <!-- {{ __('admin.request_details') }} Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin.request_details') }}</h3>
        </div>
        <div class="grid grid-cols-1 xl:grid-cols-4 gap-4 mb-4">
            <div class="bg-blue-50 dark:bg-blue-900/20 p-3 rounded-lg border border-blue-200 dark:border-blue-800 flex gap-2">
                <div class="w-10 h-10 flex items-center justify-center rounded-md text-xs" style="background-color: #153b7c; color: #fff;"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" width="24" height="24" fill="white"><!--!Font Awesome Free 6.7.2 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M152.1 38.2c9.9 8.9 10.7 24 1.8 33.9l-72 80c-4.4 4.9-10.6 7.8-17.2 7.9s-12.9-2.4-17.6-7L7 113C-2.3 103.6-2.3 88.4 7 79s24.6-9.4 33.9 0l22.1 22.1 55.1-61.2c8.9-9.9 24-10.7 33.9-1.8zm0 160c9.9 8.9 10.7 24 1.8 33.9l-72 80c-4.4 4.9-10.6 7.8-17.2 7.9s-12.9-2.4-17.6-7L7 273c-9.4-9.4-9.4-24.6 0-33.9s24.6-9.4 33.9 0l22.1 22.1 55.1-61.2c8.9-9.9 24-10.7 33.9-1.8zM224 96c0-17.7 14.3-32 32-32l224 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-224 0c-17.7 0-32-14.3-32-32zm0 160c0-17.7 14.3-32 32-32l224 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-224 0c-17.7 0-32-14.3-32-32zM160 416c0-17.7 14.3-32 32-32l288 0c17.7 0 32 14.3 32 32s-14.3 32-32 32l-288 0c-17.7 0-32-14.3-32-32zM48 368a48 48 0 1 1 0 96 48 48 0 1 1 0-96z"/></svg></div>
                <div>
                    <div class="text-lg font-semibold text-blue-600">{{ $request->entities->count() }}</div>
                    <div class="text-xs text-gray-500 mb-1">{{ __('admin.total_entities') }}</div>
                </div>
                <!-- <div class="text-xs text-gray-500">Items Found</div> -->
            </div>
            <div class="bg-green-50 dark:bg-green-900/20 p-3 rounded-lg border border-green-200 dark:border-green-800 flex gap-2">
                <div class="w-10 h-10 flex items-center justify-center rounded-md text-xs" style="background-color: #153b7c; color: #fff;">{{ $request->project->currency ?? 'DZD' }}</div>
                <div>
                    <div class="text-lg font-semibold text-green-600">{{number_format($request->entities->sum('total'), 2)}}</div>
                    <div class="text-xs text-gray-500 mb-1">{{ __('admin.total_amount') }}</div>
                </div>
            </div>
            <div class="bg-orange-50 dark:bg-orange-900/20 p-3 rounded-lg border border-orange-200 dark:border-orange-800 flex gap-2">
                <div class="w-10 h-10 flex items-center justify-center rounded-md text-xs" style="background-color: #153b7c; color: #fff;">{{ $request->project->currency ?? 'DZD' }}</div>
                <div>
                    <div class="text-lg font-semibold text-orange-600">{{number_format($request->entities->sum('tax_amount'), 2)}}</div>
                    <div class="text-xs text-gray-500 mb-1">{{ __('admin.total_tax_amount') }}</div>
                </div>
            </div>
            <div class="bg-orange-50 dark:bg-orange-900/20 p-3 rounded-lg border border-orange-200 dark:border-orange-800 flex gap-2">
                <div class="w-10 h-10 flex items-center justify-center rounded-md text-xs" style="background-color: #153b7c; color: #fff;">{{ $request->project->currency ?? 'DZD' }}</div>
                <div>
                    <div class="text-lg font-semibold text-orange-600">{{number_format($request->entities->sum('vat_included'), 2)}}</div>
                    <div class="text-xs text-gray-500 mb-1">{{ __('admin.total_amount') }} with Tax</div>
                </div>
            </div>
        </div>
        <div class="space-y-2 mb-4 text-sm">
            <div class="col-span-2">
                <span class="font-medium text-gray-500 dark:text-gray-400">{{ __('admin.invoice_files') }}:</span>
                @if($request->files->count() > 0)
                    <div class="space-y-3 mt-3">
                        @foreach($request->files as $document)
                            <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 flex items-center justify-center rounded-md bg-blue-100 dark:bg-blue-900">
                                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $document->original_name }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('admin.invoice_files') }}</p>
                                    </div>
                                </div>
                                <div class="flex-shrink-0">
                                    <a href="{{ $document->file }}" target="_blank" 
                                       class="inline-flex items-center gap-2 bg-blue-100 hover:bg-blue-200 text-blue-800 dark:bg-blue-500 dark:hover:bg-blue-600 dark:text-white px-3 py-2 rounded-lg text-sm font-medium border border-blue-200 dark:border-blue-400 shadow-sm hover:shadow transition-all duration-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                        </svg>
                                        {{ __('admin.view') }}
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="mt-3 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 flex items-center justify-center rounded-md bg-gray-100 dark:bg-gray-600">
                                <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                            </div>
                            <span class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.no_documents_uploaded') }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
        
        <!-- Detailed Entities Table -->
        <div class="mt-6">
            <h4 class="text-md font-semibold text-gray-900 dark:text-white mb-4">{{ __('admin.request_letter') }}</h4>
            <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">
                {!! $request->request_letter !!}
            </p>
        </div>
        
        <div class="overflow-x-auto mt-6">
            <table class="w-full text-sm text-left text-gray-700 dark:text-gray-300 border">
                <thead class="bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-white">
                    <tr>
                        <th class="p-2">#</th>
                        <th class="p-2">{{ __('admin.label') }}</th>
                        <th class="p-2">{{ __('admin.qty') }}</th>
                        <th class="p-2">{{ __('admin.unit') }}</th>
                        <th class="p-2">{{ __('admin.unit_price') }}</th>
                        <th class="p-2">{{ __('admin.total') }}</th>
                        <th class="p-2">{{ __('admin.tax_rate') }}</th>
                        <th class="p-2">{{ __('admin.tax_amount') }}</th>
                        <th class="p-2">{{ __('admin.vat_included') }}</th>
                        <th class="p-2">{{ __('admin.custom_duties') }}</th>
                        <th class="p-2">{{ __('admin.actions') ?? 'Actions' }}</th>
                    </tr>
                </thead>
                <tbody>
                @php
                    // Filter entities based on user role during Financial Review stage
                    $entitiesToShow = $request->entities;
                    $user = auth()->user();
                    $currentStatus = $request->current_status ?? 'Secretariat Review';
                    
                    if ($currentStatus === 'Financial Review' && !$user->hasRole(['Super Admin', 'Admin'])) {
                        $workflowService = new \App\Services\RequestWorkflowService();
                        $entitiesToShow = $workflowService->getEntitiesForUserRole($request);
                    }

                    // Determine if current user can manage entities during Financial Review
                    $canManageEntities = $currentStatus === 'Financial Review' && $user && $user->hasRole([
                        'Super Admin', 'Admin', 'DGDA', 'DGI', 'DGRAD', 'Financial Authorities'
                    ]);
                @endphp
                
                @if($entitiesToShow->count() > 0)
                        @foreach($entitiesToShow as $index => $entity)
                        <tr class="border-b {{ $entity->status === 'disabled' ? 'opacity-50 line-through' : '' }}">
                            <td class="p-2">{{ $index + 1 }}</td>
                            <td class="p-2">{{ $entity->label }}</td>
                            <td class="p-2">{{ $entity->quantity }}</td>
                            <td class="p-2">{{ $entity->unit ?? 'N/A' }}</td>
                            <td class="p-2">{{ number_format($entity->unit_price, 2) }}</td>
                            <td class="p-2">{{ number_format($entity->total, 2) }}</td>
                            <td class="p-2">{{ $entity->tax_rate }}%</td>
                            <td class="p-2">{{ number_format($entity->tax_amount, 2) }}</td>
                            <td class="p-2">{{ number_format($entity->vat_included, 2) }}</td>
                            <td class="p-2">{{ $entity->custom_duties }}</td>
                            <td class="p-2">
                                <div class="flex gap-1 flex-wrap">
                                    @if($request->current_status === 'Financial Review')
                                        @if($canManageEntities)
                                            <!-- Edit Button -->
                                            <button wire:click="editEntity('{{ $entity->id }}')" 
                                                    wire:loading.attr="disabled"
                                                    wire:target="editEntity('{{ $entity->id }}')"
                                                    class="text-xs px-2 py-1 rounded border transition-colors duration-200 bg-transparent hover:bg-green-50 dark:hover:bg-green-900/20 border-green-500 text-black dark:text-white hover:border-green-600 dark:hover:border-green-300 disabled:opacity-50 disabled:cursor-not-allowed">
                                                <span wire:loading.remove wire:target="editEntity('{{ $entity->id }}')">{{ __('admin.edit') ?? 'Edit' }}</span>
                                                <span wire:loading wire:target="editEntity('{{ $entity->id }}')" class="flex items-center">
                                                    <svg class="animate-spin -ml-1 mr-1 h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 718-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 714 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                    </svg>
                                                    Loading...
                                                </span>
                                            </button>
                                            
                                            <!-- Disable/Enable Button -->
                                            @if($entity->status === 'disabled')
                                                <button wire:click="enableEntity('{{ $entity->id }}')" 
                                                        wire:loading.attr="disabled"
                                                        wire:target="enableEntity('{{ $entity->id }}')"
                                                        class="text-xs px-2 py-1 rounded border transition-colors duration-200 bg-transparent hover:bg-yellow-50 dark:hover:bg-yellow-900/20 border-yellow-500 text-yellow-600 dark:text-yellow-400 hover:border-yellow-600 dark:hover:border-yellow-300 disabled:opacity-50 disabled:cursor-not-allowed">
                                                    <span wire:loading.remove wire:target="enableEntity('{{ $entity->id }}')">{{ __('admin.enable') ?? 'Enable' }}</span>
                                                    <span wire:loading wire:target="enableEntity('{{ $entity->id }}')" class="flex items-center">
                                                        <svg class="animate-spin -ml-1 mr-1 h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 714-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 714 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        Loading...
                                                    </span>
                                                </button>
                                            @else
                                                <button wire:click="disableEntity('{{ $entity->id }}')" 
                                                        wire:loading.attr="disabled"
                                                        wire:target="disableEntity('{{ $entity->id }}')"
                                                        class="text-xs px-2 py-1 rounded border transition-colors duration-200 bg-transparent hover:bg-red-50 dark:hover:bg-red-900/20 border-red-500 text-red-600 dark:text-red-400 hover:border-red-600 dark:hover:border-red-300 disabled:opacity-50 disabled:cursor-not-allowed">
                                                    <span wire:loading.remove wire:target="disableEntity('{{ $entity->id }}')">{{ __('admin.disable') ?? 'Disable' }}</span>
                                                    <span wire:loading wire:target="disableEntity('{{ $entity->id }}')" class="flex items-center">
                                                        <svg class="animate-spin -ml-1 mr-1 h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 818-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 714 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        Loading...
                                                    </span>
                                                </button>
                                            @endif
                                            
                                            <!-- Approve Button or Status -->
                                            @if($entity->status !== 'approved')
                                                <button wire:click="approveEntity('{{ $entity->id }}')" 
                                                        wire:loading.attr="disabled"
                                                        wire:target="approveEntity('{{ $entity->id }}')"
                                                        class="text-xs px-2 py-1 rounded border transition-colors duration-200 bg-transparent hover:bg-blue-50 dark:hover:bg-blue-900/20 border-blue-500 text-blue-600 dark:text-blue-400 hover:border-blue-600 dark:hover:border-blue-300 disabled:opacity-50 disabled:cursor-not-allowed">
                                                    <span wire:loading.remove wire:target="approveEntity('{{ $entity->id }}')">{{ __('admin.approve') ?? 'Approve' }}</span>
                                                    <span wire:loading wire:target="approveEntity('{{ $entity->id }}')" class="flex items-center">
                                                        <svg class="animate-spin -ml-1 mr-1 h-3 w-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 818-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 714 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                        </svg>
                                                        Loading...
                                                    </span>
                                                </button>
                                            @else
                                                <span class="text-xs px-2 py-1 rounded bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 border border-green-200 dark:border-green-700">
                                                    {{ __('admin.approved') ?? 'Approved' }}
                                                </span>
                                            @endif
                                        @else
                                            <!-- Render disabled/inactive buttons for unauthorized roles -->
                                            <button disabled class="text-xs px-2 py-1 rounded border border-gray-300 text-gray-400 cursor-not-allowed opacity-50">{{ __('admin.edit') ?? 'Edit' }}</button>
                                            @if($entity->status === 'disabled')
                                                <button disabled class="text-xs px-2 py-1 rounded border border-gray-300 text-gray-400 cursor-not-allowed opacity-50">{{ __('admin.enable') ?? 'Enable' }}</button>
                                            @else
                                                <button disabled class="text-xs px-2 py-1 rounded border border-gray-300 text-gray-400 cursor-not-allowed opacity-50">{{ __('admin.disable') ?? 'Disable' }}</button>
                                            @endif
                                            @if($entity->status !== 'approved')
                                                <button disabled class="text-xs px-2 py-1 rounded border border-gray-300 text-gray-400 cursor-not-allowed opacity-50">{{ __('admin.approve') ?? 'Approve' }}</button>
                                            @else
                                                <span class="text-xs px-2 py-1 rounded bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 border border-green-200 dark:border-green-700">
                                                    {{ __('admin.approved') ?? 'Approved' }}
                                                </span>
                                            @endif
                                        @endif
                                    @else
                                        <!-- Show entity status for non-Financial Review stages -->
                                        @if($entity->status === 'approved')
                                            <span class="text-xs px-2 py-1 rounded bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300 border border-green-200 dark:border-green-700">
                                                {{ __('admin.approved') ?? 'Approved' }}
                                            </span>
                                        @elseif($entity->status === 'disabled')
                                            <span class="text-xs px-2 py-1 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 border border-gray-200 dark:border-gray-600">
                                                {{ __('admin.disabled') ?? 'Disabled' }}
                                            </span>
                                        @else
                                            <span class="text-xs px-2 py-1 rounded bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300 border border-yellow-200 dark:border-yellow-700">
                                                {{ __('admin.pending') ?? 'Pending' }}
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        <!-- Total Row -->
                        @php
                            // Calculate approved entities totals
                            $approvedEntities = $request->entities->where('status', 'approved');
                            $approvedTotal = $approvedEntities->sum('total');
                            $approvedTaxAmount = $approvedEntities->sum('tax_amount');
                            $approvedVatIncluded = $approvedEntities->sum('vat_included');
                        @endphp
                        <tr class="border-t-2 bg-gray-50 dark:bg-gray-700">
            <td colspan="5" class="text-right font-bold p-2">{{ __('admin.total_approved') ?? 'Total Approved' }}:</td>
                            <td class="font-bold p-2 text-green-600">{{ number_format($approvedTotal, 2) }}</td>
                            <td class="p-2">-</td>
                            <td class="font-bold p-2 text-blue-600">{{ number_format($approvedTaxAmount, 2) }}</td>
                            <td class="font-bold p-2 text-orange-600">{{ number_format($approvedVatIncluded, 2) }}</td>
                            <td class="p-2">-</td>
                            <td class="p-2">-</td>
                        </tr>
                    @else
                        <tr>
                            <td colspan="11" class="text-center p-2">{{ __('admin.no_entities_found') }}</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Tax Exemption Certificate Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin.tax_exemption_certificate') ?? 'Tax Exemption Certificate' }}</h3>
            <div class="flex gap-2">
                @if($certificateFilename)
                    <button wire:click="downloadCertificate" class="inline-flex items-center gap-2 bg-green-100 hover:bg-green-200 text-green-800 dark:bg-green-500 dark:hover:bg-green-600 dark:text-white px-4 py-2 rounded-lg text-sm font-medium border border-green-200 dark:border-green-400 shadow-sm hover:shadow transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        {{ __('admin.download') ?? 'Download' }}
                    </button>
                @else
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('admin.certificate_will_be_generated') ?? 'Certificate will be automatically generated when request reaches Title Generation stage' }}
                    </span>
                @endif
            </div>
        </div>
        
        @if($certificateFilename)
            <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg border border-green-200 dark:border-green-800">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 flex items-center justify-center rounded-full bg-green-100 dark:bg-green-800">
                        <svg class="w-5 h-5 text-green-600 dark:text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-green-800 dark:text-green-300">{{ __('admin.certificate_available') ?? 'Certificate Available' }}</h4>
                        <p class="text-sm text-green-600 dark:text-green-400">{{ $certificateFilename }}</p>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg border border-gray-200 dark:border-gray-600">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 dark:bg-gray-600">
                        <svg class="w-5 h-5 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.certificate_not_available') ?? 'Certificate Not Available' }}</h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.certificate_auto_generation_description') ?? 'Certificate will be generated automatically when the request reaches the Title Generation stage.' }}</p>
                    </div>
                </div>
            </div>
        @endif
    </div>
    
    <!-- Calculation Summary Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin.calculation_summary') ?? 'Note de Calcul' }}</h3>
            <div class="flex gap-2">
                @if($calculationSummaryFilename)
                    <button wire:click="viewCalculationSummary" class="inline-flex items-center gap-2 bg-blue-100 hover:bg-blue-200 text-blue-800 dark:bg-blue-500 dark:hover:bg-blue-600 dark:text-white px-4 py-2 rounded-lg text-sm font-medium border border-blue-200 dark:border-blue-400 shadow-sm hover:shadow transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 616 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                        </svg>
                        {{ __('admin.view') ?? 'View' }}
                    </button>
                    <button wire:click="downloadCalculationSummary" class="inline-flex items-center gap-2 bg-green-100 hover:bg-green-200 text-green-800 dark:bg-green-500 dark:hover:bg-green-600 dark:text-white px-4 py-2 rounded-lg text-sm font-medium border border-green-200 dark:border-green-400 shadow-sm hover:shadow transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                        {{ __('admin.download') ?? 'Download' }}
                    </button>
                @else
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        {{ __('admin.calculation_summary_auto_generation') ?? 'La note de calcul sera générée automatiquement lors de la transition de l\'étape Révision Financière vers Transmission des Notes de Calcul' }}
                    </span>
                @endif
            </div>
        </div>
        
        @if($calculationSummaryFilename)
            <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg border border-green-200 dark:border-green-800">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 flex items-center justify-center rounded-full bg-green-100 dark:bg-green-800">
                        <svg class="w-5 h-5 text-green-600 dark:text-green-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-green-800 dark:text-green-300">{{ __('admin.calculation_summary_available') ?? 'Note de Calcul Disponible' }}</h4>
                        <p class="text-sm text-green-600 dark:text-green-400">{{ $calculationSummaryFilename }}</p>
                        <p class="text-xs text-green-500 dark:text-green-400 mt-1">{{ __('admin.calculation_summary_description') ?? 'Document généré automatiquement contenant le résumé des calculs fiscaux par autorité financière' }}</p>
                    </div>
                </div>
            </div>
        @else
            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg border border-gray-200 dark:border-gray-600">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 flex items-center justify-center rounded-full bg-gray-100 dark:bg-gray-600">
                        <svg class="w-5 h-5 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('admin.calculation_summary_not_available') ?? 'Note de Calcul Non Disponible' }}</h4>
                        <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('admin.calculation_summary_generation_description') ?? 'La note de calcul sera générée automatiquement lors de la transition de l\'étape « Révision Financière » vers « Transmission des Notes de Calcul ».' }}</p>
                        
                        @php
                            $currentStatus = $request->current_status ?? 'Secretariat Review';
                            $hasApprovedEntities = $request->entities()->where('status', 'approved')->count() > 0;
                        @endphp
                        
                        @if($currentStatus === 'Financial Review' && $hasApprovedEntities)
                            <div class="mt-2 p-2 bg-blue-50 dark:bg-blue-900/20 rounded border border-blue-200 dark:border-blue-800">
                                <p class="text-xs text-blue-700 dark:text-blue-300">
                                    <svg class="w-3 h-3 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    {{ __('admin.calculation_summary_ready_to_generate') ?? 'Prêt à générer: La demande contient des entités approuvées et est dans l\'étape Révision Financière.' }}
                                </p>
                            </div>
                        @elseif($currentStatus === 'Calculation Notes Transmission')
                            <div class="mt-2 p-2 bg-green-50 dark:bg-green-900/20 rounded border border-green-200 dark:border-green-800">
                                <p class="text-xs text-green-700 dark:text-green-300">
                                    <svg class="w-3 h-3 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    {{ __('admin.calculation_summary_should_be_available') ?? 'La note de calcul devrait être disponible à cette étape. Veuillez actualiser la page si elle n\'apparaît pas.' }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>
    
    <!-- Documents Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ __('admin.uploaded_documents') }}</h3>
            @php
                // Check if current user can upload documents
                $canUpload = false;
                $currentStatus = $request->current_status ?? 'Secretariat Review';
                $user = auth()->user();
                
                // Allow upload for Super Admin always
                if ($user->hasRole('Super Admin')) {
                    $canUpload = true;
                }
                // Allow upload for specific roles based on current stage
                elseif ($currentStatus === 'Secretariat Review' && $user->hasRole('Secretariat')) {
                    $canUpload = true;
                }
                elseif ($currentStatus === 'Coordinator Review' && $user->hasRole('Coordinator')) {
                    $canUpload = true;
                }
                elseif ($currentStatus === 'Financial Review' && $user->hasRole('Financial Authorities')) {
                    $canUpload = true;
                }
                elseif ($currentStatus === 'FO Preparation' && $user->hasRole('DTMF Delegation')) {
                    $canUpload = true;
                }
                elseif ($currentStatus === 'Transmission to Secretariat' && $user->hasRole('Secretariat')) {
                    $canUpload = true;
                }
                elseif ($currentStatus === 'Coordinator Final Validation' && $user->hasRole('Coordinator')) {
                    $canUpload = true;
                }
                elseif ($currentStatus === 'Ministerial Review' && $user->hasRole('Minister of Finance')) {
                    $canUpload = true;
                }
                elseif ($currentStatus === 'Title Generation' && $user->hasRole('DTMF Director')) {
                    $canUpload = true;
                }
            @endphp
            @if($canUpload)
                <x-filament-actions::actions :actions="[$this->getAction('uploadDocument')]" />
            @endif
        </div>

        @php
            $allFiles = collect();
            
            // Only add files from Documents table (newer system)
            // Exclude gallery files as they are invoice files already shown in request details section
            if($request->documents->count() > 0) {
                foreach($request->documents as $document) {
                    // Exclude auto-generated Calculation Summary documents from the "Uploaded Documents" list
                    if (\Illuminate\Support\Str::startsWith($document->file_path, 'calculation-notes/')) {
                        continue;
                    }
                    $allFiles->push((object)[
                        'type' => 'document',
                        'title' => $document->title,
                        'description' => $document->description,
                        'file_path' => $document->file_path,
                        'created_at' => $document->created_at,
                        'user' => $document->user
                    ]);
                }
            }
            
            // NOTE: Removed gallery files ($request->files) from this section
            // as they are invoice files already displayed in the request details section above
            
            // Sort by creation date (newest first)
            $allFiles = $allFiles->sortByDesc('created_at');
        @endphp
        
        @if($allFiles->count() > 0)
            <div class="space-y-2">
                @foreach($allFiles as $file)
                    <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                        <div class="flex-1 min-w-0 pr-3">
                            <div class="flex items-center gap-2">
                                <h4 class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ $file->title }}</h4>
                                @if($file->type === 'gallery')
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200">
                                        Legacy Upload
                                    </span>
                                @endif
                            </div>
                            @if($file->description)
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">{{ $file->description }}</p>
                            @endif
                            <p class="text-xs text-gray-400 mt-1">
                                Uploaded: {!! date('M d, Y h:i A',strtotime($file->created_at)) !!}
                                @if($file->user)
                                    • By: {{ $file->user->name }}
                                @endif
                            </p>
                        </div>
                        <div class="flex-shrink-0">
                            @php
                                if($file->type === 'document') {
                                    // Handle Document files
                                    $upload_disk = config('constants.upload_type', 'public');
                                    if ($upload_disk === 's3') {
                                        $fileUrl = Storage::disk('s3')->url($file->file_path);
                                    } else {
                                        $fileUrl = asset('storage/' . $file->file_path);
                                    }
                                } else {
                                    // Handle Gallery files (they already have the full URL from the accessor)
                                    $fileUrl = $file->file_path;
                                }
                            @endphp
                            <a href="{{ $fileUrl }}" target="_blank" class="inline-flex items-center gap-2 bg-blue-100 hover:bg-blue-200 text-blue-800 dark:bg-blue-500 dark:hover:bg-blue-600 dark:text-white px-4 py-2 rounded-lg text-sm font-medium border border-blue-200 dark:border-blue-400 shadow-sm hover:shadow transition-all duration-200">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 616 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                </svg>
                                {{ __('admin.view') }}
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-gray-500 dark:text-gray-400 text-center py-4">{{ __('admin.no_documents_uploaded') }}</p>
        @endif
    </div>
    <!-- {{ __('admin.calculation_note') }} -->
    @php
        // Use the stage access control service to determine if user can access the comment section
        $shouldHideCommentSection = $this->shouldHideCommentSection();
        $canUserPerformActions = $this->canUserPerformActionsOnCurrentStage();
        $userRole = $this->getCurrentUserRole();
    @endphp
    
    @if(!$canUserPerformActions && $request->current_status !== 'Approved' && $request->sub_status !== 'rejected')
        <!-- Access Restriction Notice -->
        <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg p-4 mb-6">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 flex items-center justify-center rounded-full bg-yellow-100 dark:bg-yellow-800">
                    <svg class="w-5 h-5 text-yellow-600 dark:text-yellow-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                    </svg>
                </div>
                <div>
                    <h4 class="text-sm font-medium text-yellow-800 dark:text-yellow-300">{{ __('admin.view_only_access') ?? 'View Only Access' }}</h4>
                    <p class="text-sm text-yellow-700 dark:text-yellow-400 mt-1">
                        {{ __('admin.cannot_perform_actions_current_stage') ?? 'You can view this request but cannot perform actions at the current stage' }} 
                        <span class="font-medium">{{ $request->current_status }}</span>.
                        @if($userRole)
                            {{ __('admin.your_role_is') ?? 'Your role is' }}: <span class="font-medium">{{ $userRole }}</span>.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    @endif
    
    @if($request->current_status !== 'Approved' && $request->sub_status !== 'rejected' && !$shouldHideCommentSection)
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow mb-6" id="calculation_note" x-data="{ commentText: @entangle('comment') }">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Add Comment</h3>
        </div>
        <div class="mb-4">
            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">{{ __('admin.add_comment') ?? 'Add Comment' }}</label>
            <textarea 
                wire:model.defer="comment"
                x-model="commentText"
                class="w-full p-3 border border-gray-300 dark:border-gray-600 rounded-lg resize-none bg-white dark:bg-gray-800 text-sm text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                rows="3"
                placeholder="{{ __('admin.type_comment_here') ?? 'Type your comment here...' }}"
            ></textarea>
        </div>
        <div class="flex justify-end items-center gap-2">
            @php
                $performActionText = __('admin.perform_action');
                if ($performActionText === 'admin.perform_action') {
                    $performActionText = 'Perform Action';
                }
            @endphp
            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 mr-2">{{ $performActionText }}:</span>
            @php
                $currentFlow = config('request-flow.flow');
                $currentStatus = $request->current_status ?? 'Secretariat Verification';
                $currentStep = $currentFlow[$currentStatus] ?? null;
                $decisionPoints = config('request-flow.decision_points');
                $isDecisionBased = isset($currentStep['decision_based']) && $currentStep['decision_based'];
                $hasMultipleNextStates = is_array($currentStep['next_status'] ?? null);
            @endphp
            
            @if($currentStatus !== 'Title Generation')
                @if($isDecisionBased)
                <select 
                    wire:model="selectedAction"
                    class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md text-sm bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >
                        @if(isset($decisionPoints[$currentStatus]))
                            @foreach($decisionPoints[$currentStatus] as $action => $nextStatus)
                                @php
                                    // Translate action text
                                    $actionText = __('admin.' . $action);
                                    if ($actionText === 'admin.' . $action) {
                                        $actionText = ucfirst(str_replace('_', ' ', $action));
                                    }
                                @endphp
                                <option value="{{ $action }}">{{ $actionText }}</option>
                            @endforeach
                        @else
                            @foreach($currentStep['next_status'] as $nextStatus)
                                @php
                                    // Translate next status text
                                    $statusKey = strtolower(str_replace(' ', '_', $nextStatus));
                                    $statusText = __('admin.' . $statusKey);
                                    if ($statusText === 'admin.' . $statusKey) {
                                        $statusText = $nextStatus;
                                    }
                                @endphp
                                <option value="{{ strtolower(str_replace(' ', '_', $nextStatus)) }}">{{ $statusText }}</option>
                            @endforeach
                        @endif
                    </select>
                @else
                    <select 
                        wire:model="selectedAction"
                        class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md text-sm bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                        <option value="waiting_info">{{ __('admin.waiting_info') ?? 'Waiting Info' }}</option>
                        <option value="reject">{{ __('admin.reject') ?? 'Reject' }}</option>
                        <option value="process">{{ __('admin.process') ?? 'Process' }}</option>
                    </select>
                @endif
                
                <button 
                    wire:click="processAction" 
                    wire:loading.attr="disabled"
                    wire:target="processAction"
                    type="button"
                    class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-600"
                    :disabled="!commentText || commentText.trim() === ''"
                    x-bind:class="{
                        'opacity-50 cursor-not-allowed': !commentText || commentText.trim() === '',
                        'hover:bg-blue-700': commentText && commentText.trim() !== ''
                    }"
                    style="background-color: #153b7c; color: #fff;"
                >
                    <!-- Loading Spinner -->
                    <div wire:loading wire:target="processAction" class="flex items-center">
                        <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Processing...
                    </div>
                    
                    <!-- Normal State -->
                    <div wire:loading.remove wire:target="processAction" class="flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                        @php
                            $buttonText = __('admin.send') ?? 'Send';
                            if ($currentStep && isset($currentStep['button'])) {
                                $buttonText = $currentStep['button'];
                            }
                        @endphp
                        {{ $buttonText }}
                    </div>
                </button>
            @endif
            
            @if($currentStatus === 'Title Generation')
                <button wire:click="processAction" type="button" 
                        class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-green-600 border border-transparent rounded-md shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 disabled:opacity-50 disabled:cursor-not-allowed transition-all duration-200 dark:bg-green-600 dark:hover:bg-green-700 dark:focus:ring-green-600 ml-2"
                        :disabled="!commentText || commentText.trim() === ''"
                        x-bind:class="{
                            'opacity-50 cursor-not-allowed': !commentText || commentText.trim() === '',
                            'hover:bg-green-700': commentText && commentText.trim() !== ''
                        }"
                        style="background-color: #059669; color: #fff;"
                >
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Issue Certificate
                </button>
            @endif
        </div>
    </div>
    @endif

    <!-- {{ __('admin.history') }} Section -->
    <div class="bg-white dark:bg-gray-800 p-6 rounded-lg shadow">
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">{{ __('admin.history') }}</h3>
        <div class="space-y-4">
            @if($request->tracks->count() > 0)
                @foreach($request->tracks->sortByDesc('created_at') as $track)
                <div class="flex items-start gap-3">
                    <div class="w-2 h-2 bg-gray-500 rounded-full mt-2"></div>
                    <div class="flex-1">
                        <div class="flex justify-between items-start mb-1">
                            <div class="text-sm font-medium text-gray-900 dark:text-white">{{ $track->created_at->format('M d, Y') }} | {{ $track->created_at->format('h:i A') }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $track->role }}</div>
                        </div>
                        @php
                            // Translate track status
                            $statusKey = strtolower(str_replace([' ', '-'], '_', $track->status ?? ''));
                            $translatedStatus = __('admin.' . $statusKey);
                            $displayStatus = $translatedStatus !== 'admin.' . $statusKey ? $translatedStatus : $track->status;
                        @endphp
                        <div class="text-sm text-gray-600 dark:text-gray-400">{{ $displayStatus }}</div>
                        @if($track->comment)
                            <div class="mt-2 p-2 bg-gray-50 dark:bg-gray-700 rounded text-xs text-gray-700 dark:text-gray-300">
                                <strong>{{ __('admin.comment') }}:</strong> {{ $track->comment }}
                            </div>
                        @endif
                        @if($track->remarks)
                            @php
                                // Translate common track remarks patterns
                                $remarks = $track->remarks;
                                
                                // Pattern: "Request moved to [Stage] stage" or "Moved to [Stage]"
                                if (preg_match('/^(Request moved to|Moved to)\s+(.+?)\s*(stage)?$/i', $remarks, $matches)) {
                                    $action = trim($matches[1]);
                                    $stageName = trim($matches[2]);
                                    $hasStageWord = !empty($matches[3]);
                                    
                                    // Translate the action part
                                    $actionKey = strtolower(str_replace([' ', '-'], '_', $action));
                                    $translatedAction = __('admin.' . $actionKey);
                                    $displayAction = $translatedAction !== 'admin.' . $actionKey ? $translatedAction : $action;
                                    
                                    // Translate the stage name
                                    $stageKey = strtolower(str_replace([' ', '-'], '_', $stageName));
                                    $translatedStage = __('admin.' . $stageKey);
                                    $displayStage = $translatedStage !== 'admin.' . $stageKey ? $translatedStage : $stageName;
                                    
                                    // Reconstruct the translated message
                                    if ($hasStageWord) {
                                        $translatedRemarks = $displayAction . ' ' . $displayStage . ' ' . __('admin.stage');
                                    } else {
                                        $translatedRemarks = $displayAction . ' ' . $displayStage;
                                    }
                                }
                                // Pattern: "Status updated to [Stage] due to [reason]"
                                elseif (preg_match('/^Status updated to\s+(.+?)\s+due to\s+(.+)$/i', $remarks, $matches)) {
                                    $stageName = trim($matches[1]);
                                    $reason = trim($matches[2]);
                                    
                                    $stageKey = strtolower(str_replace([' ', '-'], '_', $stageName));
                                    $translatedStage = __('admin.' . $stageKey);
                                    $displayStage = $translatedStage !== 'admin.' . $stageKey ? $translatedStage : $stageName;
                                    
                                    // Translate common reasons
                                    $reasonKey = strtolower(str_replace([' ', '-'], '_', $reason));
                                    $translatedReason = __('admin.' . $reasonKey);
                                    $displayReason = $translatedReason !== 'admin.' . $reasonKey ? $translatedReason : $reason;
                                    
                                    $translatedRemarks = __('admin.status_updated_to') . ' ' . $displayStage . ' ' . __('admin.due_to') . ' ' . $displayReason;
                                }
                                // Pattern: "[Action] at [Stage] stage"
                                elseif (preg_match('/^(.+?)\s+at\s+(.+?)\s+stage$/i', $remarks, $matches)) {
                                    $action = trim($matches[1]);
                                    $stageName = trim($matches[2]);
                                    
                                    // Translate common actions
                                    $actionMap = [
                                        'Additional information requested' => __('admin.additional_information_requested_at'),
                                        'Request rejected' => __('admin.request_rejected_at'),
                                        'Line items adjusted/rejected' => __('admin.line_items_adjusted_rejected_at'),
                                        'Process completed' => __('admin.process_completed_at'),
                                        'Comment added' => __('admin.comment_added_at'),
                                    ];
                                    
                                    $translatedAction = $actionMap[$action] ?? $action;
                                    
                                    $stageKey = strtolower(str_replace([' ', '-'], '_', $stageName));
                                    $translatedStage = __('admin.' . $stageKey);
                                    $displayStage = $translatedStage !== 'admin.' . $stageKey ? $translatedStage : $stageName;
                                    
                                    $translatedRemarks = $translatedAction . ' ' . $displayStage;
                                }
                                // Pattern: "Request auto-rejected: [reason]"
                                elseif (stripos($remarks, 'Request auto-rejected') !== false) {
                                    $translatedRemarks = __('admin.request_auto_rejected');
                                }
                                // Pattern: "Certificate issued and request approved"
                                elseif (stripos($remarks, 'Certificate issued and request approved') !== false) {
                                    $translatedRemarks = __('admin.certificate_issued_and_request_approved');
                                }
                                // Pattern: "Test request at stage: [Stage] with sub-status: [sub_status]"
                                elseif (preg_match('/^Test request at stage:\s*(.+?)\s+with sub-status:\s*(.+)$/i', $remarks, $matches)) {
                                    $stageName = trim($matches[1]);
                                    $subStatusName = trim($matches[2]);
                                    
                                    // Translate the stage name
                                    $stageKey = strtolower(str_replace([' ', '-'], '_', $stageName));
                                    $translatedStage = __('admin.' . $stageKey);
                                    $displayStage = $translatedStage !== 'admin.' . $stageKey ? $translatedStage : $stageName;
                                    
                                    // Translate the sub-status
                                    $subStatusKey = strtolower(str_replace([' ', '-'], '_', $subStatusName));
                                    $translatedSubStatus = __('admin.' . $subStatusKey);
                                    $displaySubStatus = $translatedSubStatus !== 'admin.' . $subStatusKey ? $translatedSubStatus : $subStatusName;
                                    
                                    // Create the translated message (removing "Test request at stage:" part)
                                    $translatedRemarks = $displayStage . ' ' . __('admin.with_sub_status') . ': ' . $displaySubStatus;
                                }
                                // Default: try to translate as a simple key
                                else {
                                    $remarksKey = strtolower(str_replace([' ', '-'], '_', $remarks));
                                    $translatedRemarks = __('admin.' . $remarksKey);
                                    $translatedRemarks = $translatedRemarks !== 'admin.' . $remarksKey ? $translatedRemarks : $remarks;
                                }
                            @endphp
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $translatedRemarks }}</div>
                        @endif
                    </div>
                </div>
                @endforeach
            @else
                <div class="text-sm text-gray-600 dark:text-gray-400">{{ __('admin.no_history_available') }}</div>
            @endif
        </div>
    </div>
    

{{-- Scheduling Sheet section hidden as requested --}}
{{--
@if(in_array($request->current_status, ['FO Preparation', 'Transmission to Secretariat', 'Coordinator Final Validation', 'Ministerial Review', 'Title Generation']) && $request->schedulingSheets->isNotEmpty())
    <div class="scheduling-sheet-section dark:bg-gray-800 dark:text-white" style="padding: 1.5rem; border: 1px solid #e5e7eb; border-radius: 0.5rem; margin-top: 2rem;">
        <h3 style="font-size: 1rem; font-weight: 600; margin-bottom: 1rem;">Scheduling Sheet</h3>

        @foreach($request->schedulingSheets as $sheet)
            <a href="{{ $sheet->getPdfUrl() }}" target="_blank" class="scheduling-sheet-view-btn dark:text-white" style="display: inline-flex; align-items: center; font-size: 0.875rem; font-weight: 500; color: #2563eb; background-color: #eff6ff; padding: 0.5rem 1rem; border-radius: 0.375rem; text-decoration: none;">View Scheduling Sheet</a>
        @endforeach
    </div>
@endif
--}}

    <!-- Edit Entity Modal -->
    @if($showEditModal)
        <div style="position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; background-color: rgba(0,0,0,0.5); padding: 1rem;">
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg" style="width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto;">
                <!-- Header -->
                <div class="flex justify-between items-center p-6 border-b border-gray-200 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Edit Entity</h2>
                    <button wire:click="closeEditModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
                
                <!-- Content -->
                <div class="p-6">
                    <form wire:submit.prevent="saveEntity">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Label</label>
                                <input type="text" wire:model="editingEntity.label" class="w-full p-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                @error('editingEntity.label') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quantity</label>
                                <input type="number" step="0.01" wire:model="editingEntity.quantity" class="w-full p-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                @error('editingEntity.quantity') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Unit Price</label>
                                <input type="number" step="0.01" wire:model="editingEntity.unit_price" class="w-full p-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                @error('editingEntity.unit_price') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tax Rate (%)</label>
                                <input type="number" step="0.01" wire:model="editingEntity.tax_rate" class="w-full p-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                @error('editingEntity.tax_rate') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                            
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">{{ __('admin.custom_duties') }}</label>
                                <select wire:model="editingEntity.custom_duties" class="w-full p-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                                    <option value="">Select Custom Duties</option>
                                    @foreach(\App\Models\RequestEntity::getCustomDutiesOptions() as $option)
                                        <option value="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                                @error('editingEntity.custom_duties') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        
                        <div class="flex justify-end gap-3 mt-6">
                            <button type="button" wire:click="closeEditModal" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-600 hover:bg-gray-200 dark:hover:bg-gray-500 rounded-md border border-gray-300 dark:border-gray-500">
                                Cancel
                            </button>
                            <button type="submit" 
                                    wire:loading.attr="disabled"
                                    wire:target="saveEntity"
                                    class="px-4 py-2 text-sm font-medium text-white rounded-md border transition-colors duration-200 disabled:opacity-50 disabled:cursor-not-allowed" 
                                    style="background-color: #153b7c; border-color: #153b7c;" 
                                    onmouseover="this.style.backgroundColor='#0f2c5c'" 
                                    onmouseout="this.style.backgroundColor='#153b7c'">
                                <!-- Loading Spinner -->
                                <div wire:loading wire:target="saveEntity" class="flex items-center">
                                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 714 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Saving...
                                </div>
                                
                                <!-- Normal State -->
                                <div wire:loading.remove wire:target="saveEntity" class="flex items-center">
                                    Save Changes
                                </div>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('livewire:init', function () {
            Livewire.on('open-url', function (event) {
                window.open(event.url, '_blank');
            });
        });
    </script>

</x-filament-panels::page>
