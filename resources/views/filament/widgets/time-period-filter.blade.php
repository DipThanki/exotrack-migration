<x-filament::widget>
    <div class="w-full max-w-xs">
        <x-filament::input.select 
            wire:model.live="period" 
            class="w-full text-sm border-gray-300 dark:border-gray-600 rounded-lg focus:border-primary-500 focus:ring-primary-500"
        >
            @foreach (\App\Filament\Widgets\TimePeriodFilter::getOptions() as $value => $label)
                <option value="{{ $value }}" {{ $period === $value ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </x-filament::input.select>
    </div>
</x-filament::widget>
