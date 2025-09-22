<?php

namespace App\Filament\Pages\Auth;

use App\Mail\PasswordResetOtpMail;
use App\Models\PasswordResetOtp;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Actions\Action;

class RequestPasswordReset extends SimplePage implements HasForms
{
    protected static string $view = 'filament.pages.auth.request-password-reset';
    
    use InteractsWithForms;
    
    public ?string $email = null;

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('email')
                    ->label(__('Email address'))
                    ->email()
                    ->required()
                    ->autocomplete('email')
                    ->autofocus()
                    ->extraInputAttributes(['tabindex' => 1]),
            ]);
    }

    public function request(): void
    {
        $data = $this->form->getState();

        $user = User::where('email', $data['email'])->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => __('admin.no_account_found'),
            ]);
        }

        // Create OTP
        $otpRecord = PasswordResetOtp::createForEmail($data['email'], 10);

        // Get applicant name
        $applicantName = $user ? trim($user->first_name . ' ' . $user->last_name) : null;

        // Send OTP email
        try {
            Mail::to($data['email'])->send(new PasswordResetOtpMail(
                $data['email'],
                $otpRecord->otp,
                10,
                $applicantName
            ));

            Notification::make()
                ->title(__('OTP Sent Successfully'))
                ->body(__('A 6-digit verification code has been sent to your email address. Please check your inbox.'))
                ->success()
                ->send();

            // Redirect to OTP verification page
            $this->redirect('/admin/verify-otp?email=' . urlencode($data['email']));

        } catch (\Exception $e) {
            Notification::make()
                ->title(__('Email Sending Failed'))
                ->body(__('There was an error sending the verification code. Please try again.'))
                ->danger()
                ->send();

            \Log::error('Password reset OTP email failed: ' . $e->getMessage());
        }
    }

    public function getTitle(): string|Htmlable
    {
        return __('Reset Password');
    }

    public function getHeading(): string|Htmlable
    {
        return __('Reset your password');
    }

    public function getSubHeading(): string|Htmlable|null
    {
        return __('Enter your email address and we\'ll send you a verification code.');
    }

    protected function getFormActions(): array
    {
        return [
            $this->getRequestFormAction(),
        ];
    }

    protected function getRequestFormAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('request')
            ->label(__('Send Verification Code'))
            ->submit('request')
            ->color('primary')
            ->size('lg');
    }
}
