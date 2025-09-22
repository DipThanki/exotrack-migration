<x-filament::page>
    <div class="space-y-6">
        <div class="text-xl font-semibold mb-2">
            {{ __('admin.project_details') }} #{{ $record->reference }}
            <div class="text-sm text-gray-500">
                <small>{{ __('admin.last_updated') }}: {{ \Carbon\Carbon::parse($record->updated_at)->format('M d, Y') }}</small>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Project Info -->
            <x-filament::card>
                <div class="text-lg font-bold mb-4">{{ __('admin.project_info') }}</div>
                @if($record->project)
                    <dl class="space-y-4 text-sm">
                        <div class="grid grid-cols-2 gap-4">
                            <dt><b>{{ __('admin.project_name') }}:</b> {{ $record->project->name ?? 'N/A' }}</dt>
                            <dt><b>{{ __('admin.amount') }}:</b> {{ $record->project->currency ?? 'DZD' }} {{ number_format($record->project->amount ?? 0, 2) }}</dt>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <dt><b>{{ __('admin.begin_date') }}:</b> {{ $record->project->begin_date ?? 'N/A' }}</dt>
                            <dt><b>{{ __('admin.end_date') }}:</b> {{ $record->project->end_date ?? 'N/A' }}</dt>
                        </div>
                        <div>
                            <dt><b>{{ __('admin.description') }}:</b></dt>
                            <dd class="mt-1">{!! $record->project->description ?? 'No description available' !!}</dd>
                        </div>
                        <div>
                            <dt><b>{{ __('admin.document') }}:</b></dt>
                            <dd class="mt-2">
                                @if($record->project->all_files && $record->project->all_files->count() > 0)
                                    <div class="space-y-2">
                                        @foreach ($record->project->all_files as $key => $file)
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm">{{ $key + 1 }}.</span>
                                                <a href="{{ $file->file }}" target="_blank" class="text-blue-600 hover:text-blue-800 underline">{{ $file->original_name }}</a>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="text-gray-500">{{ __('admin.no_documents_uploaded') }}</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="text-gray-500">No project associated with this contract.</p>
                @endif
            </x-filament::card>

            <!-- Contract Info -->
            <x-filament::card>
                <div class="text-lg font-bold mb-4">Contract Info</div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 mt-4 text-sm">
                    <dt><b>{{ __('admin.signed_by') }}:</b> {{ $record->signed_by }}</dt>
                    <dt><b>{{ __('admin.position') }}:</b> {{ $record->position }}</dt>
                    <dt><b>{{ __('admin.organization') }}:</b> {{ $record->organization }}</dt>
                    <dt><b>{{ __('admin.place') }}:</b> {{ $record->place }}</dt>
                    <dt><b>{{ __('admin.date_of_signing') }}:</b> {{ $record->date_of_signing }}</dt>
                    <dt><b>{{ __('admin.document') }}:</b>
                        @if($record->all_files->count() > 0)
                            <div class="space-y-2 mt-2">
                                @foreach($record->all_files as $document)
                                    <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                        <div>
                                            <h4 class="font-medium text-gray-900 dark:text-white">{{ $document->original_name }}</h4>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ $document->file }}" target="_blank" class="inline-flex items-center gap-2 bg-blue-100 hover:bg-blue-200 text-blue-800 dark:bg-blue-500 dark:hover:bg-blue-600 dark:text-white px-4 py-2 rounded-lg text-sm font-medium border border-blue-200 dark:border-blue-400 shadow-sm hover:shadow transition-all duration-200">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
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
                            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">{{ __('admin.no_documents_uploaded') }}</p>
                        @endif
                    </dt>
                </dl>
            </x-filament::card>
        </div>
    </div>

    <!-- Addresses -->
    <div class="w-full">
        <x-filament::card>
            <div class="text-lg font-bold mb-2">{{ __('admin.addresses') }}</div>
            <div class="overflow-x-auto w-full">
                <table class="w-full table-auto border-collapse text-sm divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-medium dark:bg-gray-800 dark:text-gray-200">
                        <tr>
                            <th class="px-4 py-3 text-left">{{ __('admin.no') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('admin.country') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('admin.providence') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('admin.city') }}</th>
                            <th class="px-4 py-3 text-left">{{ __('admin.municipality') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100 dark:bg-gray-900 dark:divide-gray-700">
                        @if($record?->addresses?->count() > 0)
                        @foreach($record?->addresses as $index => $address)
                            <tr>
                                <td class="px-4 py-3">{{ $index + 1 }}</td>
                                <td class="px-4 py-3">{{ $address->country }}</td>
                                <td class="px-4 py-3">{{ $address->providence }}</td>
                                <td class="px-4 py-3">{{ $address->city }}</td>
                                <td class="px-4 py-3">{{ $address->municipality }}</td>
                            </tr>
                        @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="text-center p-2">{{ __('admin.no_addresses_found') }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </x-filament::card>
    </div>

    <!-- Requests -->
    <div class="w-full">
        <x-filament::card>
            <div class="text-lg font-bold mb-2">{{ __('admin.requests') }}</div>
            <div class="overflow-x-auto w-full">
                <table class="w-full table-auto border-collapse text-sm divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-600 uppercase dark:bg-gray-800 dark:text-gray-200">
                        <tr>
                            <th class="px-4 py-3">{{ __('admin.no') }}</th>
                            <th class="px-4 py-3">{{ __('admin.request_no') }}</th>
                            <th class="px-4 py-3">{{ __('admin.created_date') }}</th>
                            <th class="px-4 py-3">{{ __('admin.status') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-700 dark:bg-gray-800">
                        @if($record?->requests?->count() > 0)
                        @foreach($record?->requests as $index => $request)
                            <tr>
                                <td class="px-4 py-3">{{ $index + 1 }}</td>
                                <td class="px-4 py-3">#{{ $request->request_unique_number }}</td>
                                <td class="px-4 py-3">{{ \Carbon\Carbon::parse($request->created_at)->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-block rounded-full px-2 py-0.5 text-xs font-semibold
                                        @if($request->status === 'pending')
                                            bg-yellow-100 text-yellow-800
                                        @elseif($request->status === 'approved')
                                            bg-green-100 text-green-800
                                        @elseif($request->status === 'rejected')
                                            bg-red-100 text-red-800
                                        @else
                                            bg-gray-100 text-gray-800
                                        @endif">
                                        {{ ucfirst($request->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                        @else
                            <tr>
                                <td colspan="4" class="text-center p-2">{{ __('admin.no_requests_found') }}</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </x-filament::card>
    </div>
</x-filament::page>
