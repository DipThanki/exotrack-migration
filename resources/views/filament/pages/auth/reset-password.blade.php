<x-filament-panels::page.simple>
    <div class="w-full">
        <form wire:submit="resetPassword" class="space-y-6">
            {{ $this->form }}
            
            <div class="flex flex-col gap-4">
                <x-filament::button
                    type="submit"
                    color="primary"
                    size="lg"
                    class="w-full"
                >
                    {{ __('Reset Password') }}
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page.simple>
