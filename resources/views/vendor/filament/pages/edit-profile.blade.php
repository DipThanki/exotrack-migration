<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <x-filament::button type="submit" wire:loading.attr="disabled" style="margin-top: 10px; width: 20%;">
            <div wire:loading.remove wire:target="save">
                Save
            </div>
            <div wire:loading wire:target="save" class="flex items-center gap-2" style="width: 20%;">
                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>Saving...
            </div>
        </x-filament::button>
    </form>
</x-filament-panels::page>
