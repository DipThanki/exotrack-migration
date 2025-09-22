<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\GuestController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\ContractController;
use App\Http\Controllers\Api\V1\RequestController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\HomeController;

Route::prefix('V1')->group(function () {
    Route::post('signup', [GuestController::class, 'signup']);
    Route::post('login', [GuestController::class, 'login']);
    Route::post('forgot-password', [GuestController::class, 'forgotPassword']);
    Route::post('reset-password', [GuestController::class, 'resetPassword']);
    Route::post('content/{slug}', [GuestController::class, 'getContent']);
    Route::post('send-otp', [GuestController::class, 'sendOtp']);
    Route::post('verify-otp', [GuestController::class, 'verifyOtp']);
    Route::post('faqs', [GuestController::class, 'faqs']);
    Route::post('checkmobile', [GuestController::class, 'checkMobile']);

    Route::post('upload-file', [UserController::class, 'uploadFile']);
    Route::post('edit-file', [UserController::class, 'editFile']);
    Route::delete('delete-file', [UserController::class, 'deleteFile']);
    Route::post('contact-us', [GuestController::class, 'contactUs']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('profile', [UserController::class, 'getProfile']);
        Route::put('profile', [UserController::class, 'editProfile']);
        Route::put('change-password', [UserController::class, 'changePassword']);
        Route::put('change-email', [UserController::class, 'updateEmail']);
        Route::post('notifications', [UserController::class, 'notificationList']);
        Route::get('logout', [UserController::class, 'logout']);
        Route::delete('account', [UserController::class, 'deleteAccount']);

        // Route::post('upload-file', [UserController::class, 'uploadFile']);
        // Route::post('edit-file', [UserController::class, 'editFile']);
        // Route::delete('delete-file', [UserController::class, 'deleteFile']);

        Route::prefix('project')->group(function () {
            Route::post('create', [ProjectController::class, 'create']);
            Route::delete('delete', [ProjectController::class, 'delete']);
            Route::post('view', [ProjectController::class, 'view']);
            //Route::post('list', [ProjectController::class, 'list']);
            Route::post('view-project-applicate', [ProjectController::class, 'viewProjectApplicate']);
            Route::post('list', [ProjectController::class, 'list']);
            Route::post('get-list-all', [ProjectController::class, 'getListAll']);

            Route::post('list-address', [ProjectController::class, 'listAddress']);

        });

        Route::prefix('contract')->group(function () {
            Route::post('create', [ContractController::class, 'create']);
            Route::post('view', [ContractController::class, 'view']);
            Route::post('list', [ContractController::class, 'list']);
            Route::delete('delete', [ContractController::class, 'delete']);
        });

        Route::prefix('request')->group(function () {
            Route::post('create', [RequestController::class, 'create']);
            Route::post('view', [RequestController::class, 'view']);
            Route::post('list', [RequestController::class, 'list']);
            Route::delete('delete', [RequestController::class, 'delete']);
        });

        Route::prefix('document')->group(function () {
            Route::put('change-name', [DocumentController::class, 'changeDocumentName']);
            Route::post('view', [DocumentController::class, 'getDocument']);
            Route::post('list', [DocumentController::class, 'listDocuments']);
            Route::delete('delete', [DocumentController::class, 'deleteDocument']);
        });
    });
});
