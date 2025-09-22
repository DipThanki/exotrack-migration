<?php

namespace App\Filament\Pages\Auth;

use App\Models\PasswordResetOtp;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Request;
use Illuminate\Validation\ValidationException;

class VerifyOtp extends SimplePage implements HasForms
{
    use InteractsWithForms;
    
    protected static string $view = 'filament.pages.auth.verify-otp';
    protected static ?string $title = 'Verify OTP';
    protected static ?string $slug = 'verify-otp';
    
    public ?string $email = null;
    public ?string $otp = null;
    public array $data = [];

    public function mount(): void
    {
        $this->email = request()->get('email');
        
        if (!$this->email) {
            $this->redirect('/admin/password-reset/request');
            return;
        }
        
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('otp')
                    ->label(__('Verification Code'))
                    ->placeholder(__('Enter 6-digit code'))
                    ->required()
                    ->length(6)
                    ->numeric()
                    ->autofocus()
                    ->extraInputAttributes([
                        'tabindex' => 1,
                        'class' => 'text-center text-2xl tracking-widest',
                        'autocomplete' => 'one-time-code'
                    ])
                    ->helperText(__('Check your email for the 6-digit verification code'))
            ])
            ->statePath('data');
    }

    public function verify(): void
    {
        $data = $this->form->getState();

        $otpRecord = PasswordResetOtp::findValidOtp($this->email, $data['otp']);

        if (!$otpRecord) {
            throw ValidationException::withMessages([
                'otp' => __('Invalid or expired verification code. Please try again.'),
            ]);
        }

        // Mark OTP as used
        $otpRecord->markAsUsed();

        Notification::make()
            ->title(__('Code Verified'))
            ->body(__('Your verification code has been confirmed. You can now reset your password.'))
            ->success()
            ->send();

        // Redirect to password reset page with verified email
        $this->redirect('/admin/reset-password?email=' . urlencode($this->email) . '&token=' . $otpRecord->id);
    }

    public function resendOtp(): void
    {
        // Redirect back to request password reset to resend OTP
        $this->redirect('/admin/password-reset/request');
    }

    public function getTitle(): string|Htmlable
    {
        return __('Verify Your Code');
    }

    public function getHeading(): string|Htmlable
    {
        return __('Enter verification code');
    }

    public function getSubHeading(): string|Htmlable|null
    {
        return __('We sent a 6-digit code to :email', ['email' => $this->email]);
    }

    protected function getFormActions(): array
    {
        return [
            $this->getVerifyFormAction(),
            $this->getResendOtpFormAction(),
        ];
    }

    protected function getVerifyFormAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('verify')
            ->label(__('Verify Code'))
            ->submit('verify')
            ->color('primary')
            ->size('lg');
    }

    protected function getResendOtpFormAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('resendOtp')
            ->label(__('Resend Code'))
            ->submit('resendOtp')
            ->color('gray')
            ->size('lg');
    }

}
