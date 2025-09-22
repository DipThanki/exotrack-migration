<?php

namespace App\Filament\Pages\Auth;

use App\Models\PasswordResetOtp;
use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ResetPassword extends SimplePage implements HasForms
{
    use InteractsWithForms;
    
    protected static string $view = 'filament.pages.auth.reset-password';
    protected static ?string $slug = 'reset-password';
    
    public ?string $email = null;
    public ?string $token = null;
    public array $data = [];

    public function mount(?string $email = null, ?string $token = null): void
    {
        $this->email = $email ?? request()->get('email');
        $this->token = $token ?? request()->get('token');
        
        if (!$this->email || !$this->token) {
            $this->redirect('/admin/password-reset/request');
            return;
        }

        // Verify token (OTP record ID) is valid
        $otpRecord = PasswordResetOtp::find($this->token);
        if (!$otpRecord || $otpRecord->email !== $this->email || !$otpRecord->is_used) {
            Notification::make()
                ->title(__('Invalid Reset Link'))
                ->body(__('This password reset link is invalid or has expired.'))
                ->danger()
                ->send();
                
            $this->redirect('/admin/password-reset/request');
            return;
        }
        
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('password')
                    ->label(__('New Password'))
                    ->password()
                    ->required()
                    ->confirmed()
                    ->minLength(8)
                    ->rule('regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).+$/')
                    ->helperText(__('Password must contain at least 8 characters with uppercase, lowercase, and numbers'))
                    ->autofocus()
                    ->extraInputAttributes(['tabindex' => 1]),
                    
                TextInput::make('password_confirmation')
                    ->label(__('Confirm New Password'))
                    ->password()
                    ->required()
                    ->extraInputAttributes(['tabindex' => 2]),
            ])
            ->statePath('data');
    }

    public function resetPassword(): void
    {
        $data = $this->form->getState();

        // Find user
        $user = User::where('email', $this->email)->first();
        if (!$user) {
            throw ValidationException::withMessages([
                'password' => __('User not found.'),
            ]);
        }

        // Update password
        $user->update([
            'password' => Hash::make($data['password']),
            'remember_token' => null,
        ]);

        // Fire password reset event
        event(new PasswordReset($user));

        // Clean up used OTP records for this email
        PasswordResetOtp::where('email', $this->email)->delete();

        Notification::make()
            ->title(__('Password Reset Successful'))
            ->body(__('Your password has been updated successfully. You can now login with your new password.'))
            ->success()
            ->send();

        // Redirect to login page
        $this->redirect(filament()->getLoginUrl());
    }

    public function getTitle(): string|Htmlable
    {
        return __('Reset Password');
    }

    public function getHeading(): string|Htmlable
    {
        return __('Set your new password');
    }

    public function getSubHeading(): string|Htmlable|null
    {
        return __('Enter a strong password for your account: :email', ['email' => $this->email]);
    }

    protected function getFormActions(): array
    {
        return [
            $this->getResetFormAction(),
        ];
    }

    protected function getResetFormAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('reset')
            ->label(__('Reset Password'))
            ->submit('resetPassword')
            ->color('primary')
            ->size('lg');
    }

}
