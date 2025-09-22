<x-filament::page>
    <div class="space-y-6">
        <div class="text-xl font-semibold mb-2">
            {{ __('admin.project_details') }} #{{ $record->reference }}
            <div class="text-sm text-gray-500">
                <small>{{ __('admin.last_updated') }}: {{ \Carbon\Carbon::parse($record->updated_at)->format('M d, Y') }}</small>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6">
            <!-- Project Info -->
            <x-filament::card>
                <div class="text-lg font-bold mb-4">{{ __('admin.project_info') }}</div>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-2 mt-4 text-sm">
                    <dt><b>{{ __('admin.project_name') }}:</b> {{ $record->name }}</dt>
                    <dt><b>{{ __('admin.amount') }}:</b> {{ $record->currency }} {{ number_format($record->amount, 2) }}</dt>
                    <dt><b>{{ __('admin.begin_date') }}:</b> {{ $record->begin_date }}</dt>
                    <dt><b>{{ __('admin.end_date') }}:</b> {{ $record->end_date }}</dt>
                    <dt><b>{{ __('admin.description') }}:</b> {!! $record->description !!}</dt>
                    <dt><b>{{ __('admin.document') }}:</b>
                        @if($record->all_files->count() > 0)
                            <div class="space-y-2 mt-2">
                                @foreach($record->all_files as $file)
                                    <div class="flex justify-between items-center p-3 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                        <div>
                                            <h4 class="font-medium text-gray-900 dark:text-white">{{ $file->original_name }}</h4>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ $file->file }}" target="_blank" class="inline-flex items-center gap-2 bg-blue-100 hover:bg-blue-200 text-blue-800 dark:bg-blue-500 dark:hover:bg-blue-600 dark:text-white px-4 py-2 rounded-lg text-sm font-medium border border-blue-200 dark:border-blue-400 shadow-sm hover:shadow transition-all duration-200">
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
</x-filament::page>
