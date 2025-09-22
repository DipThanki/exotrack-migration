<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Models\Content;
use App\Models\Faq;
use App\Models\ContactUs;
use App\Models\UserEmailLog;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use App\Helpers\ResponseHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\App;
use App\Http\Controllers\Api\ResponseController;

class GuestController extends ResponseController
{
    public function signup(Request $request)
    {
        // Validate request input
        if ($this->directValidation([
            'first_name' => ['required', 'max:100'],
            'last_name' => ['required', 'max:100'],
            'company_name' => ['required', 'max:100'],
            'email' => $this->validationService->emailUniqueRules(),
            'country_code' => ['required', 'max:10'],
            'mobile' => $this->validationService->mobileRules($request),
            'password' => $this->validationService->passwordRules(),
        ], [
            'email.unique' => __('api.error_already_taken', ['attribute' => 'email']),
            'password.regex' => __('api.error_password'),
        ]));

        $user = UserEmailLog::where('email', $request->email)->first();

        // if (!$user || $user->otp !== $request->otp) {
        //     return ResponseHelper::send(400, __('api.error_invalid_otp'));
        // }

        if (now()->greaterThan($user->otp_expires_at)) {
            return ResponseHelper::send(400, __('api.error_otp_expired'));
        }

        // User creation and authentication logic
        $user = User::create([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'name' => generateUsername($request->first_name.'-'.$request->last_name),
            'company_name' => $request->company_name,
            'email' => $request->email,
            'password' => $request->password,
            'type' => 'user',
            'country_code' => $request->country_code,
            'mobile' => $request->mobile,
        ]);

        if ($user) {
            // Log in the user after signup (Authenticate user)
            Auth::login($user);
            // Generate token
            $token = $user->createCustomToken('API Token', 60);
            return ResponseHelper::send(200, __('api.success_register'), $this->get_user_data($token));
        }
        return ResponseHelper::send(412, __('api.error_something_wrong'));
    }

    public function login(Request $request)
    {
        $this->directValidation([
            'email' => $this->validationService->emailExistsRules(),
            'password' => $this->validationService->passwordRules(),
        ], [
            'email.exists' => __('api.error_not_exists', ['attribute' => 'email']),
            'password.regex' => __('api.error_password'),
        ]);

        // Authentication logic
        //$credentials = $request->only('email', 'password') + ['type' => 'user'];
        $user = User::where('email', $request->email)
            ->whereIn('type', ['user', 'project_manager']) // ✅ check both types
            ->first();
        if (!$user || !Hash::check($request->password, $user->password)) {
            return ResponseHelper::send(401, __('api.error_invalid_credentials'));
        }

        if ($user->status !== 'active') {
            return ResponseHelper::send(412, __('api.error_account_inactive'));
        }

        Auth::login($user);

        $token = $user->createCustomToken('API Token', 60);
        return ResponseHelper::send(200, __('api.success_login'), $this->get_user_data($token));

        // if (Auth::attempt($credentials)) {
        //     $user = Auth::user();

        //     // Check if the user is active
        //     if ($user->status === 'active') {
        //         // Generate API token
        //         $token = $user->createCustomToken('API Token', 60);
        //         return ResponseHelper::send(200, __('api.success_login'), $this->get_user_data($token));
        //     }

        //     // If the user is inactive, log out and return error response
        //     Auth::logout();
        //     return ResponseHelper::send(412, __('api.error_account_inactive'));
        // }

        // // If authentication fails, return invalid credentials response
        // return ResponseHelper::send(401, __('api.error_invalid_credentials'));
    }

    public function forgotPassword(Request $request)
    {
        $this->directValidation([
            'email' => $this->validationService->emailExistsRules(),
        ]);

        // Get user first name if it's for forgot password
        $user = User::where('email', $request->email)->first();
        $applicantName = $user ? $user->first_name : null;
        
        if (register_user_email($request->email, $applicantName)) {
            return ResponseHelper::send(200, __('api.success_send_otp'));
        }
        return ResponseHelper::send(412, __('api.error_something_wrong'));
    }

    public function sendOtp(Request $request)
    {
        \Log::info('REQUEST: '.json_encode($request->all()));
        $userId = $request->user_id ?? null;
        $is_login = $request->is_login ?? 'no';
        // Apply rate limiting (throttle: 1 request per minute per email)
        if($is_login == 'yes') {
            $this->directValidation([
                'email' => $this->validationService->emailExistsRules(),
                'first_name' => ['nullable', 'string', 'max:100'],
            ]);
        } else {
            $this->directValidation([
                'email' => $this->validationService->emailUniqueRules($userId),
                'first_name' => ['nullable', 'string', 'max:100'],
            ]);
        }


        if (RateLimiter::tooManyAttempts($request->email, 5)) {
            \Log::info('TOO MANY ATTEMPTS');
            return ResponseHelper::send(429, __('api.error_many_request'));
        }

        RateLimiter::hit($request->email, 60); // 60 seconds window

        // Get applicant first name from request or existing user
        $applicantName = null;
        if ($request->filled('first_name')) {
            // Use provided first name
            $applicantName = $request->first_name;
        } else if($is_login == 'yes') {
            // For existing users, get first name from database
            $user = User::where('email', $request->email)->first();
            $applicantName = $user ? $user->first_name : null;
        }

        // Proceed with OTP generation and sending
        if (register_user_email($request->email, $applicantName)) {
            \Log::info('OTP SENT');
            return ResponseHelper::send(200, __('api.success_send_otp'));
        }
        \Log::info('OTP NOT SENT');
        return ResponseHelper::send(400, __('api.error_something_wrong'));
    }

    public function verifyOtp(Request $request)
    {
        $this->directValidation([
            'email' => $this->validationService->emailLogsExistsRules(),
            'otp' => ['required', 'numeric'],
        ]);

        $user = UserEmailLog::where('email', $request->email)->first();

        if (!$user || $user->otp !== $request->otp) {
            return ResponseHelper::send(400, __('api.error_invalid_otp'));
        }

        if (now()->greaterThan($user->otp_expires_at)) {
            return ResponseHelper::send(400, __('api.error_otp_expired'));
        }

        // OTP is valid, proceed with the password reset or other action
        return ResponseHelper::send(200, __('api.success_otp_valid'));
    }

    public function resetPassword(Request $request)
    {
        // Validate the incoming request
        $this->directValidation([
            'email' => $this->validationService->emailExistsRules(),
            'new_password' => $this->validationService->passwordRules(),
            'conf_new_password' => ['required', 'same:new_password'],
        ], [
            'conf_new_password.same' => __('api.error_password_mismatch'),
        ]);

        // Find the user by email
        $user = User::where(['email' => $request->email])->first();

        // Check if the user was found and proceed
        if ($user) {
            // Hash the new password before saving it
            $user->update(['password' => $request->new_password]);

            // Remove OTP logs after successful password reset
            UserEmailLog::where('email', $request->email)->delete();
            return ResponseHelper::send(200, __('api.success_reset_password'));
        }
        return ResponseHelper::send(412, __('api.error_something_went_wrong'));
    }

    public function getContent(Request $request, $slug)
    {
        $validSlugs = ['term-condition', 'privacy-policy', 'about-us','privacy_policy','term_condition'];

        $lang = $request->lang ?? 'en';
        if (!in_array($slug, $validSlugs)) {
            return ResponseHelper::send(404, __('api.error_invalid_content_type'));
        }
        // Assuming content is stored in the database
        $content = Content::where(['slug' => $slug, 'lang' => $lang])->first();
        if ($content) {
            return ResponseHelper::send(200, __('api.success_get_content'), $content->content);
        }

        return ResponseHelper::send(404, __('api.error_content_not_found'));
    }

    public function faqs(Request $request)
    {
        $lang = $request->lang ?? 'en';
        $data = Faq::where(['lang' => $lang, 'status' => 'active'])->latest()->Details()->get();
        return ResponseHelper::send(200, __('api.success'), $data);
    }

    public function contactUs(Request $request){
        $this->directValidation([
            'email' => ['required', 'email'],
            'subject' => ['required', 'max:255'],
            'message' => ['required', 'max:5000'],
        ]);

        ContactUs::create([
            'email' => $request->email,
            'subject' => $request->subject,
            'message' => $request->message,
        ]);
        return ResponseHelper::send(200, __('api.success'));
    }

    public function checkMobile(Request $request)
    {
        $this->directValidation([
            'email' => ['required', 'email', 'max:100'],
            'country_code' => ['required', 'string', 'max:10'],
            'mobile' => ['required', 'numeric', 'digits_between:8,15'],
            'lang' => ['nullable', 'string', 'in:en,fr'],
        ]);
        
        // Set locale based on language parameter
        $lang = $request->lang ?? 'en';
        App::setLocale($lang);

        $conflicts = [];
        
        // Check if email exists (including soft deleted users)
        $emailUser = User::withTrashed()
            ->where('email', $request->email)
            ->first();
        
        if ($emailUser) {
            $conflicts[] = 'email';
        }
        
        // Check if mobile with country code exists (including soft deleted users)
        $mobileUser = User::withTrashed()
            ->where('country_code', $request->country_code)
            ->where('mobile', $request->mobile)
            ->first();
        
        if ($mobileUser) {
            $conflicts[] = 'mobile';
        }
        
        // If no conflicts found, return success
        if (empty($conflicts)) {
            return ResponseHelper::send(200, __('api.success_mobile_email_available'), [
                'available' => true,
                'message' => __('api.success_mobile_email_available')
            ]);
        }
        
        // If conflicts found, return failure with details
        $errorMessageKey = '';
        $errorMessage = '';
        if (count($conflicts) === 2) {
            // Both email and mobile exist
            $errorMessageKey = 'api.error_email_mobile_both_exist';
            $errorMessage = __('api.error_email_mobile_both_exist');
        } else if (in_array('email', $conflicts)) {
            // Only email exists
            $errorMessageKey = 'api.error_email_exists';
            $errorMessage = __('api.error_email_exists');
        } else if (in_array('mobile', $conflicts)) {
            // Only mobile exists
            $errorMessageKey = 'api.error_mobile_exists';
            $errorMessage = __('api.error_mobile_exists');
        }
        
        return ResponseHelper::send(400, $errorMessage, [
            'available' => false,
            'conflicts' => $conflicts,
            'message' => $errorMessage
        ]);
    }
}
