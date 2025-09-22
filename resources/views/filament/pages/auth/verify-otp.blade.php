<x-filament-panels::page.simple>
    <div class="w-full">
        <form wire:submit="verify" class="space-y-6">
            {{ $this->form }}
            
            <div class="flex flex-col gap-4">
                <x-filament::button
                    type="submit"
                    color="primary"
                    size="lg"
                    class="w-full"
                >
                    {{ __('Verify Code') }}
                </x-filament::button>
                
                <div class="text-center space-y-2">
                    <p class="text-sm text-gray-600">
                        {{ __('Didn\'t receive the code?') }}
                    </p>
                    <x-filament::link href="{{ '/admin/password-reset/request' }}" tag="a">
                        {{ __('Back to email entry') }}
                    </x-filament::link>
                </div>
            </div>
        </form>
    </div>
</x-filament-panels::page.simple>
