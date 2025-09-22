<?php

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function authenticate($request, array $guards)
    {
        dd(11);
        // Check if the request has the custom authorization header
        if ($request->hasHeader('VAuthorization')) {
            $token = str_replace('Bearer ', '', $request->header('VAuthorization'));
            $request->headers->set('Authorization', 'Bearer ' . $token);
            parent::authenticate($request, $guards);
        }
    }
}
