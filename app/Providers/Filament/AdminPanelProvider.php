<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Support\HtmlString;
use Filament\Support\Colors\Color;
use Filament\Widgets;
use App\Models\GeneralSetting;
use Filament\Navigation\MenuItem;
use App\Filament\Pages\EditProfile;
use App\Filament\Pages\ChangePassword;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use App\Http\Middleware\DefineConstants;
use Filament\Support\Assets\Css;
use Filament\Facades\Filament;
use App\Livewire\LanguageSwitcher;
use Filament\Navigation\NavigationItem;
use Filament\Support\Enums\IconSize;
use Filament\Tables\Table;

class AdminPanelProvider extends PanelProvider
{
    public function boot(): void
    {
        // Configure table defaults globally to disable summaries
        Table::configureUsing(function (Table $table): void {
            $table->defaultSort('created_at', 'desc');
        });
    }

    public function panel(Panel $panel): Panel
    {
        // GeneralSetting::defineConstants();
        // $siteLogo = GeneralSetting::where('unique_name', 'site_logo')->first()->value ?? '';
        // $siteName = GeneralSetting::where('unique_name', 'site_name')->first()->value ?? '';
        // $siteFavicon = GeneralSetting::where('unique_name', 'Favicon')->first()->value ?? '';
        if (!app()->runningInConsole() && \Schema::hasTable('general_settings')) {
            GeneralSetting::defineConstants();

            $siteLogo = GeneralSetting::where('unique_name', 'site_logo')->first()->value ?? '';
            $siteName = GeneralSetting::where('unique_name', 'site_name')->first()->value ?? '';
            $siteFavicon = GeneralSetting::where('unique_name', 'Favicon')->first()->value ?? '';
        } else {
            // Optional fallback defaults
            $siteLogo = '';
            $siteName = config('app.name', 'My App');
            $siteFavicon = '';
        }
        return $panel
            ->default()
            ->brandLogo($siteLogo)
            ->brandLogoHeight('40px')
            ->favicon($siteFavicon)
            ->brandName($siteName)
            ->id('admin')
            ->path('admin')
            ->sidebarWidth('16rem')
            ->collapsedSidebarWidth('6rem')
            ->login()
            ->passwordReset(\App\Filament\Pages\Auth\RequestPasswordReset::class)
            ->assets([
                Css::make('custom-filament-styles', resource_path('css/app.css')),
                Css::make('fo-scheduling-styles', resource_path('css/fo-scheduling.css')),
            ])
            ->colors([
                'primary' => '#17418A',
            ])
            // Disabled Filament database notifications to use custom notification system
            // ->databaseNotifications()
            // ->databaseNotificationsPolling('30s')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                Widgets\AccountWidget::class,
                // Widgets\FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                \App\Http\Middleware\SetLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                DefineConstants::class,
                'filament.admin.auth',
            ])
            ->renderHook(
                'panels::sidebar.nav.end',
                fn () => auth()->user()?->can('view_roles') ? '' : new HtmlString(
                    <<<HTML
                    <script>
                        document.addEventListener("DOMContentLoaded", function() {
                            function hideShieldNavigation() {
                                // Hide individual menu items
                                const items = Array.from(document.querySelectorAll("a"));
                                let hiddenItems = 0;

                                items.forEach(item => {
                                    if (item.href.includes("/admin/roles") || item.href.includes("/admin/permissions")) {
                                        const li = item.closest("li");
                                        if (li) {
                                            li.style.display = "none";
                                            hiddenItems++;
                                        }
                                    }
                                });

                                // Hide the navigation group if it contains Shield-related items
                                const navGroups = document.querySelectorAll('[class*="fi-sidebar-group"]');
                                navGroups.forEach(group => {
                                    const groupLabel = group.querySelector('[class*="fi-sidebar-group-label"]');
                                    if (groupLabel && (
                                        groupLabel.textContent.toLowerCase().includes('shield') ||
                                        groupLabel.textContent.toLowerCase().includes('security') ||
                                        groupLabel.textContent.toLowerCase().includes('access')
                                    )) {
                                        // Check if all items in this group are hidden
                                        const groupItems = group.querySelectorAll('li');
                                        const visibleItems = Array.from(groupItems).filter(item =>
                                            item.style.display !== 'none' &&
                                            !item.querySelector('a[href*="/admin/roles"], a[href*="/admin/permissions"]')
                                        );

                                        if (visibleItems.length === 0 ||
                                            group.querySelectorAll('a[href*="/admin/roles"], a[href*="/admin/permissions"]').length > 0) {
                                            group.style.display = "none";
                                        }
                                    }
                                });

                                // Alternative approach: Hide by looking for specific patterns
                                const allNavItems = document.querySelectorAll('[class*="fi-sidebar-item"]');
                                allNavItems.forEach(item => {
                                    const link = item.querySelector('a');
                                    if (link && (link.href.includes('/admin/roles') || link.href.includes('/admin/permissions'))) {
                                        // Hide the parent group if this is the only/last visible item
                                        let parent = item.closest('[class*="fi-sidebar-group"]');
                                        if (parent) {
                                            const siblingItems = parent.querySelectorAll('[class*="fi-sidebar-item"]:not([style*="display: none"])');
                                            if (siblingItems.length <= 2) { // Assuming roles and permissions are the only items
                                                parent.style.display = "none";
                                            }
                                        }
                                        item.style.display = "none";
                                    }
                                });
                            }

                            // Run immediately and also after a short delay to catch dynamic content
                            hideShieldNavigation();
                            setTimeout(hideShieldNavigation, 100);
                            setTimeout(hideShieldNavigation, 500);

                            // Function to hide table summary rows
                            function hideTableSummaries() {
                                // Hide summary rows by various selectors
                                const summarySelectors = [
                                    '.fi-ta-summary',
                                    '.fi-ta-summary-row', 
                                    '[data-summary]',
                                    '.filament-tables-summary-row',
                                    '.filament-tables-summary',
                                    '.fi-ta-summary-header',
                                    '.fi-ta-summary-footer',
                                    'tfoot .fi-ta-summary',
                                    'tfoot tr[data-summary="true"]',
                                    'tbody tr[data-summary]',
                                    'tr[class*="summary"]',
                                    'tr[data-type="summary"]',
                                    '.summary-row',
                                    '.table-summary'
                                ];

                                summarySelectors.forEach(selector => {
                                    const elements = document.querySelectorAll(selector);
                                    elements.forEach(element => {
                                        element.style.display = 'none';
                                        element.style.visibility = 'hidden';
                                        element.style.height = '0';
                                        element.style.overflow = 'hidden';
                                    });
                                });

                                // Hide rows containing specific text
                                const allRows = document.querySelectorAll('tr');
                                allRows.forEach(row => {
                                    const text = row.textContent || row.innerText;
                                    if (text.includes('This page') || 
                                        text.includes('All requests') || 
                                        text.includes('Summary') ||
                                        text.match(/^\s*(Sum|Average|Count|Total)\s*:/)) {
                                        row.style.display = 'none';
                                    }
                                });
                            }

                            // Run summary hiding immediately and on intervals
                            hideTableSummaries();
                            setTimeout(hideTableSummaries, 100);
                            setTimeout(hideTableSummaries, 500);
                            setTimeout(hideTableSummaries, 1000);

                            // Set up a mutation observer to hide summaries when new content is loaded
                            const observer = new MutationObserver(function(mutations) {
                                hideTableSummaries();
                            });

                            observer.observe(document.body, {
                                childList: true,
                                subtree: true
                            });

                            // Hide summaries on any table-related events
                            document.addEventListener('livewire:load', hideTableSummaries);
                            document.addEventListener('livewire:update', hideTableSummaries);
                        });
                    </script>
                    HTML
                )
            )
            ->profile(EditProfile::class)
            ->userMenuItems([
                'profile' => MenuItem::make()
                    ->label(fn () => __('admin.edit_profile'))
                    ->url(fn (): string => EditProfile::getUrl())
                    ->icon('heroicon-m-user-circle'),
                'change_password' => MenuItem::make()
                    ->label(fn () => __('admin.change_password'))
                    ->url(fn (): string => ChangePassword::getUrl())
                    ->icon('heroicon-m-lock-closed'),
            ])
            ->renderHook('panels::global-search.after', function () {
                return new \Illuminate\Support\HtmlString(view('components.language-switcher')->render());
            })
            // Add custom notification bell with redirections
            ->renderHook(
                'panels::topbar.end',
                fn () => view('livewire.notification-bell-wrapper')
            )
            ->globalSearch(false);
    }
}
