@php
    $logoutUrl = route('filament.auth.logout');
@endphp

<form action="{{ $logoutUrl }}" method="POST" class="flex items-center">
    @csrf

    <button
        type="submit"
        class="flex items-center gap-2 px-3 py-2 text-sm font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white"
    >
        <x-heroicon-m-arrow-left-on-rectangle class="w-5 h-5" />
        <span>{{ __('Logout') }}</span>
    </button>
</form>
