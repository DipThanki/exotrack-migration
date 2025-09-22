<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationGroup;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Table;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Schema::defaultStringLength(191);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Note: Table summaries will be handled via CSS since summarizers() method doesn't exist in this Filament version

        // Add custom validation rule for current password
        Validator::extend('current_password', function ($attribute, $value, $parameters, $validator) {
            return Hash::check($value, auth()->user()->password);
        });

        Validator::replacer('current_password', function ($message, $attribute, $rule, $parameters) {
            return str_replace(':attribute', $attribute, 'The :attribute is incorrect.');
        });

        Filament::serving(function () {
            Filament::registerNavigationItems([
                NavigationItem::make('Roles')
                    ->label('Roles')
                    ->url('/admin/roles') // ✅ Adjust if your route differs
                    ->icon('heroicon-o-shield-check')
                    ->group('Filament Shield') // ✅ Group name
                    ->visible(fn () => auth()->user()?->hasRole('Super Admin')), // ✅ Visibility condition
            ]);
        });

        FilamentView::registerRenderHook(
            'footer.end',
            fn () => view('vendor.filament-panels.pages.custom-footer')
        );

        // Configure Filament Tables globally to remove 'All' pagination option
        Table::configureUsing(function (Table $table): void {
            $table->paginationPageOptions([10, 25, 50, 100]);
        });
    }
}
