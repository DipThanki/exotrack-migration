<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\GeneralSetting;
use Illuminate\Support\Facades\Schema;

class DefineConstants
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle($request, Closure $next)
    {
        // if (!app()->runningInConsole() && Schema::hasTable('general_settings')) {
        //     GeneralSetting::defineConstants();
        // }
        // return $next($request);

        if (
            !app()->runningInConsole() &&
            Schema::hasTable('general_settings')
        ) {
            try {
                GeneralSetting::defineConstants();
            } catch (\Throwable $e) {
                // Optionally log the error or fail silently during early boot
                // Log::warning('Unable to define constants: ' . $e->getMessage());
            }
        }

        return $next($request);
    }
}
