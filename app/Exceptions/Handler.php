<?php

namespace App\Exceptions;

use Throwable;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Helpers\ResponseHelper;

class Handler extends ExceptionHandler
{
    protected $dontReport = [];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        // Optional custom registrations
    }

    public function render($request, Throwable $e)
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            if ($e instanceof MethodNotAllowedHttpException) {
                return $this->apiResponse(405, 'The HTTP method used is not allowed.');
            }

            if ($e instanceof NotFoundHttpException) {
                return $this->apiResponse(404, 'The requested resource was not found.');
            }

            if ($e instanceof TokenMismatchException) {
                return $this->apiResponse(419, 'Session expired. Please try again.');
            }

            if ($e instanceof ValidationException) {
                return $this->apiResponse(422, 'Validation failed.', $e->errors());
            }

            if ($e instanceof ModelNotFoundException) {
                return $this->apiResponse(404, 'The requested model was not found.');
            }

            return $this->apiResponse(500, 'Server Error: ' . $e->getMessage());
        }

        return parent::render($request, $e);
    }

    private function apiResponse($status, $message, $data = null)
    {
        return ResponseHelper::send($status, $message, $data ?? new \stdClass());
    }
}
