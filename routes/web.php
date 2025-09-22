<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use App\Models\User;
use App\Http\Controllers\DocumentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

Route::post('documents/store', [DocumentController::class, 'store'])->name('documents.store');

Route::post('/admin/change-language', function (Request $request) {
    $locale = $request->input('locale');
    Session::put('locale', $locale);    
    app()->setLocale($locale);    
    return redirect()->back();
})->name('admin.change-language');

Route::redirect('/', 'admin/')->name('dashboard');

// OTP-based password reset routes
Route::get('/admin/verify-otp', \App\Filament\Pages\Auth\VerifyOtp::class)->name('admin.verify-otp');
Route::get('/admin/reset-password', \App\Filament\Pages\Auth\ResetPassword::class)->name('admin.reset-password');

// Test routes for password reset
Route::get('/test-reset-password/{email}', function ($email) {
    $service = new \App\Services\PasswordResetService();
    $result = $service->sendResetLink($email);
    return response()->json(['success' => $result]);
});

Route::get('/reset-password/{token}', function ($token) {
    return view('auth.reset-password', ['token' => $token]);
});

Route::post('/reset-password/{token}', function ($token, Request $request) {
    $service = new \App\Services\PasswordResetService();
    $result = $service->resetPassword($token, $request->password);
    return response()->json(['success' => $result]);
});

Route::get('/test-smtp', function () {
    try {
        Mail::raw('This is a test email to verify SMTP configuration.', function ($message) {
            $message->to('vaibhav654478@mailinator.com')
                    ->subject('SMTP Test Email');
        });

        return '✅ Test email sent successfully.';
    } catch (\Exception $e) {
        return '❌ Failed to send email: ' . $e->getMessage();
    }
});

Route::get('/test-otp/{email}', function ($email) {
    try {
        $user = \App\Models\User::where('email', $email)->first();
        if (!$user) {
            return '❌ User not found with email: ' . $email;
        }
        
        // Create OTP
        $otpRecord = \App\Models\PasswordResetOtp::createForEmail($email, 10);
        
        // Send OTP email
        Mail::to($email)->send(new \App\Mail\PasswordResetOtpMail(
            $email,
            $otpRecord->otp,
            10
        ));
        
        return '✅ OTP email sent successfully to: ' . $email . ' | OTP: ' . $otpRecord->otp;
    } catch (\Exception $e) {
        return '❌ Failed to send OTP email: ' . $e->getMessage();
    }
});

Route::get('Check-roles', function () {
    $user = User::where('id', 2)->first();
    $user->assignRole('admin');
});
