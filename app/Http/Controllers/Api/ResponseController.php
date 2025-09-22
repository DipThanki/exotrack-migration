<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Helpers\ResponseHelper;
use App\Models\User;
use App\Services\ValidationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;

class ResponseController extends Controller
{
    public $errors;
    protected $validationService;

    public function __construct(ValidationService $validationService)
    {
        $this->errors = null;
        $this->validationService = $validationService;
    }
    public function directValidation(array $rules, array $messages = [], $data = null)
    {
        $data = $data ?? request()->all(); // Use null coalescing to get data.
        $validator = Validator::make($data, $rules, $messages);

        // Check if validation fails
        if ($validator->fails()) {
            $this->errors = $validator->errors(); // Capture all error messages
            return $this->sendError(); // Call sendError to handle the response
        }

        // Return validated data if successful.
        return $validator->validated();
    }

    public function sendError($message = null, $array = true)
    {
        // Use the captured errors if any
        $message = $this->errors ? $this->errors->first() : ($message ?: __('api.err_something_went_wrong'));
        throw new HttpResponseException(
            response()->json([
                'status' => 412,
                'message' => $message,
                'data' => $array ? [] : new \stdClass(),
            ], 412)
        );
        // Send the response with the error messages
        //return ResponseHelper::send(412, $message, ($array) ? [] : new \stdClass());
    }

    public function sendResponse($status, $message, $result = null, $extra = null)
    {
        return ResponseHelper::send($status, $message, $result, $extra);
    }

    public function get_user_data($token = null)
    {
        $userId = Auth::id();
        
        // Cache user data for 10 minutes (600 seconds) to avoid repeated DB queries
        $cacheKey = "user_data_" . $userId;
        
        $user_data = Cache::remember($cacheKey, 600, function () use ($userId) {
            return User::where('id', $userId)->first();
        });
        
        $base_data = [
            'id' => $user_data->id,
            'first_name' => $user_data->first_name ?? '',
            'last_name' => $user_data->last_name ?? '',
            'company_name' => $user_data->company_name ?? '',
            'country_code' => $user_data->country_code,
            'mobile' => $user_data->mobile,
            'email' => $user_data->email,
            'profile_image' => $user_data->profile_image,
            'type' => $user_data->type,
            'token' => $token ?? '',
        ];
        return $base_data;
    }
}
