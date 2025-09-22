<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserEmailLog;
use App\Models\Galleries;
use App\Services\ValidationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\Project;
use App\Models\Address;
use App\Models\ContractInfo;
use App\Models\ContractGallery;
use App\Models\Request as RequestModel;
use App\Models\RequestEntity;
use App\Models\RequestFile;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Cache;

class UserController extends ResponseController
{
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->validationService = $validationService;
    }

    public function getProfile(Request $request)
    {
        return ResponseHelper::send(200, __('api.success'), $this->get_user_data());
    }

    public function editProfile(Request $request)
    {
        $userId = $request->user()->id;
        $this->directValidation([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'company_name' => ['required', 'string', 'max:100'],
            'country_code' => ['required', 'max:10'],
            'mobile' => $this->validationService->mobileRules($request, $userId),
            'profile_image' => ['nullable', 'image'],
        ]);
        $user = $request->user();
        // Check if profile image exists in the request and upload
        if ($request->hasFile('profile_image')) {
            $imagePath = upload_file('profile_image', 'user_profiles');

            // Optionally delete the old profile image
            if ($user->profile_image) {
                un_link_file($user->profile_image);
            }
            // Update user profile with new image path
            $user->update([
                'profile_image' => $imagePath,
            ]);
        }
        $username = generateUsername($request->input('name'));
        $user->update([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'name' => generateUsername($request->first_name.'-'.$request->last_name),
            'company_name' => $request->company_name,
            'country_code' => $request->country_code,
            'mobile' => $request->mobile,
        ]);
        
        // Clear cached user data after profile update
        Cache::forget("user_data_" . $userId);
        
        return ResponseHelper::send(200, __('api.success_profile_update'), $this->get_user_data());
    }

    public function changePassword(Request $request)
    {
        $this->directValidation([
            'old_password' => $this->validationService->passwordRules(),
            'new_password' => $this->validationService->passwordRules(),
        ]);

        // Password change logic
        $user = $request->user();
        if (Hash::check($request->old_password, $user->password)) {
            $user->update(['password' => $request->new_password]);
            return ResponseHelper::send(200, __('api.success_change_password'), $this->get_user_data());
        } else {
            return ResponseHelper::send(400, __('api.error_invalid_password'));
        }
    }

    public function updateEmail(Request $request)
    {
        $userId = $request->user()->id;
        $this->directValidation([
            'email' => $this->validationService->emailUniqueRules($userId),
            //'password' => ['required'],
            'otp' => ['required'],
        ]);

        $user = $request->user();

        // if (!Hash::check($request->password, $user->password)) {
        //     return ResponseHelper::send(401, __('api.error_invalid_password'));
        // }

        $userlog = UserEmailLog::where('email', $request->email)->first();

        if (!$userlog || $userlog->otp !== $request->otp) {
            return ResponseHelper::send(400, __('api.error_invalid_otp'));
        }

        if (now()->greaterThan($userlog->otp_expires_at)) {
            return ResponseHelper::send(400, __('api.error_otp_expired'));
        }

        $user->update(['email' => $request->email]);

        return ResponseHelper::send(200, __('api.success_change_email'), $this->get_user_data());
    }

    public function notificationList(Request $request)
    {
        $userId = $request->user()->id;
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 0;

        // Retrieve notifications for user
        $notifications = Notification::where('user_id', $userId)
            ->latest()
            ->limit($limit)
            ->offset($offset)
            ->get(['id', 'title', 'message', 'read', 'created_at', 'object_type', 'object_id', 'push_type']);

        // Update notifications as read
        Notification::where('user_id', $userId)
            ->whereIn('id', $notifications->pluck('id'))
            ->update(['read' => true]);

        // Format response with the expected format
        $formattedNotifications = $notifications->map(function ($notification) {
            return [
                'id' => $notification->id,
                'title' => $notification->title,
                'message' => $notification->message,
                'read' => $notification->read,
                'created_at' => $notification->created_at,
                'object_type' => $notification->object_type,
                'object_id' => $notification->object_id,
                'push_type' => $notification->push_type,
            ];
        });

        return ResponseHelper::send(200, __('api.success'), $formattedNotifications);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return ResponseHelper::send(200, __('api.success_logout'));
    }

    public function deleteAccount(Request $request)
    {
        $user = $request->user();
        $request->user()->currentAccessToken()->delete();
        $user->delete();
        return ResponseHelper::send(200, __('api.success_delete_account'));
    }

    public function uploadFile(Request $request)
    {
        $this->directValidation([
            'file' => ['required', 'file'],
            //'user_id' => ['required', 'uuid', Rule::exists('users', 'id')]
        ]);
        $admin = User::where('type', 'admin')->first();

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = upload_file('file', 'project');

            $gallery = Galleries::create([
                'user_id' => $request->user_id ?? $admin->id,
                'file' => $path,
                'original_name' => $file->getClientOriginalName() ?? null,
                'extension' => $file->getClientOriginalExtension() ?? null,
                'size' => $file->getSize() ?? null,
                'type' => $request->type ?? 'document',
                'object_type' => $request->object_type ?? 'project',
            ]);
            return ResponseHelper::send(200, __('api.success'), $gallery);
        }
        return ResponseHelper::send(412, __('api.error_something_went_wrong'));
    }

    public function deleteFile(Request $request)
    {
        $this->directValidation([
            'id' => ['required', Rule::exists('galleries', 'id')],
        ]);

        $gallery = Galleries::find($request->id);
        if ($gallery) {
            un_link_file($gallery->file);
            $gallery->delete();
            return ResponseHelper::send(200, __('api.success_remove_file'));
        }
        return ResponseHelper::send(404, __('api.error_file_not_found'));
    }

    public function editFile(Request $request)
    {
        $this->directValidation([
            'id' => ['required', Rule::exists('galleries', 'id')],
            'original_name' => ['required'],
        ]);

        $gallery = Galleries::find($request->id);
        if ($gallery) {
            $gallery->original_name = $request->original_name;
            $gallery->save();
            return ResponseHelper::send(200, __('api.success'));
        }
        return ResponseHelper::send(404, __('api.error_file_not_found'));
    }
}
