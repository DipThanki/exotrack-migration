@props([
    'user' => filament()->auth()->user(),
])

@if ($user)
    <x-filament::avatar
        :src="filament()->getUserAvatarUrl($user)"
        :alt="__('filament-panels::layout.avatar.alt', ['name' => filament()->getUserName($user)])"
        :attributes="
            \Filament\Support\prepare_inherited_attributes($attributes)
                ->class(['fi-user-avatar'])
        "
    />
@else
    {{-- Fallback for when no user is available --}}
    <x-filament::avatar
        src="{{ asset('path/to/default-avatar.png') }}"
        alt="{{ __('filament-panels::layout.avatar.alt', ['name' => 'Guest']) }}"
        :attributes="
            \Filament\Support\prepare_inherited_attributes($attributes)
                ->class(['fi-user-avatar'])
        "
    />
@endif
