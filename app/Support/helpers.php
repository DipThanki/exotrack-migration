<?php

use App\Models\User;
use Illuminate\Support\Str;
use App\Models\UserEmailLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\User_Password_Send_OTP_Mail;
use App\Mail\PasswordResetOtpMail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

if (!function_exists('generateUsername')) {
    function generateUsername($name)
    {
        // Convert the name to a URL-friendly version
        $baseUsername = Str::slug($name);

        // Step 1: Check if username exists
        $username = $baseUsername;
        $counter = 1;

        // Step 2: Append a number to make it unique if needed
        while (User::where('name', $username)->exists()) {
            $username = $baseUsername . $counter;
            $counter++;
        }

        return $username;
    }
}

if (!function_exists('get_header_auth_token')) {
    function get_header_auth_token()
    {
        $full_token = request()->header('VAuthorization');
        return (substr($full_token, 0, 7) === 'Bearer ') ? substr($full_token, 7) : null;
    }
}

if (!function_exists('register_user_email')) {
    function register_user_email($email, $applicantName = null){
        // Check if environment is local
        if (in_array(env('APP_ENV'), config('constants.static_email_otp'))) {
            // Static OTP for local environment (development)
            //$otp = 123456;
            $otp = rand(111111, 999999);
        } else {
            // Random OTP for production/live environment
            $otp = rand(111111, 999999);
        }

        // Update or create user email log entry
        $user = UserEmailLog::updateOrCreate(
            ['email' => $email],
            ['email' => $email]
        );

        if ($user) {
            // Update OTP and timestamp
            $user->update([
                'otp' => $otp,
                'otp_expires_at' => now()->addMinutes(10),
            ]);

            // Send OTP email
            // Mail::to($user->email)->send(new User_Password_Send_OTP_Mail($otp, $applicantName, 10));
            Mail::to($user->email)->send(new PasswordResetOtpMail(
                $user->email,
                $otp,
                10,
                $applicantName
            ));
            return true;
        }
        return false;
    }
}

if (!function_exists('checkFileExist')) {
    // function checkFileExist($path, $default_key = null)
    // {
    //     $defaultImage = $default_key ? config('constants.' . $default_key) : null;

    //     if (empty($path)) {
    //         return $defaultImage;
    //     }

    //     // Clean URL to relative path if needed
    //     $relativePath = str_replace(URL::to('/') . '/', '', $path);

    //     // Full absolute file path in public directory
    //     $fullPath = public_path($relativePath);

    //     // Check if file exists in /public
    //     if (file_exists($fullPath)) {
    //         return asset($relativePath); // return full URL
    //     }

    //     return $defaultImage;
    // }

    function checkFileExist($path, $default_key = null)
    {
        $defaultImage = $default_key ? config('constants.default.' . $default_key) : null;

        if (empty($path)) {
            return $defaultImage;
        }

        // Performance optimization: Skip file existence checks only for production environment
        if (app()->environment(['production'])) {
            // For API calls, assume file exists and return the URL directly
            $disk = config('constants.upload_type', 's3');
            
            // If path is already a full URL, return as is
            if (filter_var($path, FILTER_VALIDATE_URL)) {
                return $path;
            }
            
            // If path is full URL, extract relative
            $relativePath = str_replace(URL::to('/') . '/', '', $path);
            
            // For S3, construct URL without existence check for performance
            if ($disk === 's3') {
                try {
                    return Storage::disk($disk)->url($relativePath);
                } catch (\Exception $e) {
                    Log::warning('S3 URL generation failed: ' . $e->getMessage());
                    return $defaultImage;
                }
            }
            
            // For local disk, return asset URL directly
            return asset($relativePath);
        }

        // Original logic for non-API requests or local development with file checks
        $disk = config('constants.upload_type', 's3');
        $relativePath = str_replace(URL::to('/') . '/', '', $path);

        try {
            if (Storage::disk($disk)->exists($relativePath)) {
                return Storage::disk($disk)->url($relativePath);
            }
        } catch (\Exception $e) {
            // Handle S3 errors gracefully
            if (app()->environment('local')) {
                Log::warning('S3 file check failed in local environment: ' . $e->getMessage());
                return $defaultImage;
            }
            throw $e;
        }

        return $defaultImage;
    }
}


if (!function_exists('upload_file')) {
    function upload_file(string $file_name, string $path_key): string
    {
        $request = request();
        $storedPath = '';

        if ($request->hasFile($file_name) && $request->file($file_name)->isValid()) {
            $upload_path = config('constants.upload_paths.' . $path_key, 'uploads/misc');
            $upload_disk = config('constants.upload_type', 's3');

            $storedPath = $request->file($file_name)->store($upload_path, $upload_disk);
        } else {
            abort(422, 'Valid file and upload path required.');
        }

        return $storedPath;
    }
}

if (!function_exists('un_link_file')) {
    function un_link_file(string $image_url): bool
    {
        if (empty($image_url)) {
            Log::warning('Empty file name provided to un_link_file()');
            return false;
        }

        try {
            $upload_disk = config('constants.upload_type', 's3');
            $default_url = URL::to('/');
            $default_images = config('constants.default', []);

            $relative_path = str_replace($default_url . '/', '', $image_url);
            $default_list = is_array($default_images)
                ? array_map(fn($item) => str_replace($default_url . '/', '', $item), array_values($default_images))
                : [];

            if (!in_array($relative_path, $default_list)) {
                Storage::disk($upload_disk)->delete($relative_path);
            }

            return true;
        } catch (\Exception $e) {
            Log::error('File deletion error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('genUniqueStr')) {
    function genUniqueStr($prefix = '', $length = 10, $table = null, $field = null, $isAlphaNum = false)
    {
        $arr = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0'];
        if ($isAlphaNum) {
            $arr = array_merge($arr, array(
                'a', 'b', 'c', 'd', 'e', 'f',
                'g', 'h', 'i', 'j', 'k', 'l',
                'm', 'n', 'o', 'p', 'r', 's',
                't', 'u', 'v', 'x', 'y', 'z',
                'A', 'B', 'C', 'D', 'E', 'F',
                'G', 'H', 'I', 'J', 'K', 'L',
                'M', 'N', 'O', 'P', 'R', 'S',
                'T', 'U', 'V', 'X', 'Y', 'Z'));
        }
        $token = $prefix;
        $maxLen = max(($length - strlen($prefix)), 0);
        for ($i = 0; $i < $maxLen; $i++) {
            $index = rand(0, count($arr) - 1);
            $token .= $arr[$index];
        }
        if (isTokenExist($token, $table, $field)) {
            return genUniqueStr($prefix, $length, $table, $field, $isAlphaNum);
        } else {
            return $token;
        }
    }
}

if (!function_exists('isTokenExist')) {
    function isTokenExist($token, $table, $field)
    {
        if ($token != '') {
            $isExist = DB::table($table)->where($field, $token)->count();
            if ($isExist > 0) {
                return true;
            } else {
                return false;
            }
        } else {
            return true;
        }
    }
}

if (!function_exists('upload_public_file')) {
    function upload_public_file(string $file_name, string $path_key): string
    {
        $request = request();
        $storedPath = '';

        if ($request->hasFile($file_name) && $request->file($file_name)->isValid()) {
            $file = $request->file($file_name);
            
            $upload_path = config('constants.upload_paths.' . $path_key, 'uploads/misc');
            $destination = public_path($upload_path);
            
            // Ensure the destination directory exists
            if (!file_exists($destination)) {
                mkdir($destination, 0755, true);
            }

            // Create a unique filename *before* moving
            $extension = $file->getClientOriginalExtension();
            $filename = uniqid('', true) . '.' . $extension;
            
            // Move the file to public path
            $file->move($destination, $filename);
            
            // Return the relative path from public/
            $storedPath = $upload_path . '/' . $filename;
            
        } else {
            abort(422, 'Valid file and upload path required.');
        }
        return $storedPath;
    }
}


