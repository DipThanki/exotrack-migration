<?php

namespace App\Filament\Pages;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ChangePassword extends Page implements HasForms
{
    use InteractsWithForms;
    
    protected static ?string $navigationIcon = 'heroicon-o-lock-closed';
    protected static string $view = 'filament.pages.change-password';
    protected static bool $shouldRegisterNavigation = false;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('current_password')
                    ->label(__('admin.current_password'))
                    ->password()
                    ->required()
                    ->rule('current_password')
                    ->validationAttribute(__('admin.current_password')),
                
                TextInput::make('password')
                    ->label(__('admin.new_password'))
                    ->password()
                    ->required()
                    ->rule(Password::default())
                    ->same('password_confirmation')
                    ->validationAttribute(__('admin.new_password')),
                
                TextInput::make('password_confirmation')
                    ->label(__('admin.confirm_password'))
                    ->password()
                    ->required()
                    ->validationAttribute(__('admin.confirm_password')),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        auth()->user()->update([
            'password' => Hash::make($data['password']),
        ]);

        $this->form->fill();

        Notification::make()
            ->title(__('admin.password_changed_successfully'))
            ->success()
            ->send();
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.change_password');
    }

    public function getTitle(): string
    {
        return __('admin.change_password');
    }

    public function getHeading(): string
    {
        return __('admin.change_password');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label(__('admin.change_password'))
                ->submit('save'),
        ];
    }
}
