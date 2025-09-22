<?php

namespace App\Providers;

use BezhanSalleh\FilamentShield\Resources\RoleResource;
use Illuminate\Support\ServiceProvider;

class FilamentShieldServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Override the canAccess method for Role resource
        RoleResource::canAccess(function () {
            return auth()->user()->can('view_role') || 
                   auth()->user()->can('manage_role');
        });
    }
}