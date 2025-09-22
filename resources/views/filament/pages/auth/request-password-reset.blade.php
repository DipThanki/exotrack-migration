<x-filament-panels::page.simple>
    <div class="w-full">
        <form wire:submit="request" class="space-y-6">
            {{ $this->form }}
            
            <div class="flex flex-col gap-4">
                <x-filament::button
                    type="submit"
                    color="primary"
                    size="lg"
                    class="w-full"
                >
                    {{ __('Send Verification Code') }}
                </x-filament::button>
                
                <div class="text-center">
                    <x-filament::link href="{{ filament()->getLoginUrl() }}" tag="a">
                        {{ __('Back to login') }}
                    </x-filament::link>
                </div>
            </div>
        </form>
    </div>
    
    <script>
    document.addEventListener('livewire:init', function() {
        Livewire.on('redirectToOtp', function(data) {
            window.location.href = data.url;
        });
    });
    </script>
</x-filament-panels::page.simple>
