<?php

namespace App\Filament\Pages;

use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class EditProfile extends Page
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-user';
    // protected static ?string $navigationGroup = 'Account Settings';
    protected static string $view = 'vendor.filament.pages.edit-profile';
    //protected static ?string $title = 'Edit Profile';

    public function getTitle(): string
    {
        return __('admin.edit_profile');
    }

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        if (! auth()->check()) {
            return false;
        }
        return auth()->user()->can('page_EditProfile') || auth()->user()->can('manage_EditProfile');
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'name' => Auth::user()->name,
            'email' => Auth::user()->email,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->required()
                    ->email()
                    ->maxLength(255),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();
        
        Auth::user()->update($data);
        
        Notification::make()
            ->title(__('admin.profile_updated_successfully'))
            ->success()
            ->send();
    }
}