<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfNotFilamentAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // Allow login and password reset routes
        if (
            $request->is('admin/login') ||
            $request->is('admin/login/*') ||
            $request->is('admin/password-reset') ||
            $request->is('admin/password-reset/*') ||
            $request->is('documents/store')
        ) {
            return $next($request);
        }

        if (!auth()->check()) {
            return redirect('/admin/login');
        }

        return $next($request);
    }
}

