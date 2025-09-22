<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use App\Filament\Widgets\TimePeriodFilter;
use App\Filament\Widgets\SummaryCards;
use App\Filament\Widgets\RequestStatusChart;
use App\Filament\Widgets\WeeklyRequestTrendChart;
use App\Filament\Widgets\AvgProcessingTimeChart;
use App\Filament\Widgets\AvgTreatmentTimeChart;
use App\Filament\Widgets\AmountsProcessedChart;
use App\Filament\Widgets\OverdueRequestsChart;
use App\Filament\Widgets\RequestsAndAmountsChart;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static string $routePath = '/';

    public static function canAccess(): bool
    {
        if (! auth()->check()) {
            return false;
        }
        
        $user = auth()->user();
        
        // Hide dashboard from validators (users with type='user' and role is not null)
        if ($user->type === 'user' && !is_null($user->role)) {
            return false;
        }
        
        return true;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.dashboard');
    }

    public function getTitle(): string
    {
        return __('admin.dashboard');
    }

    public function getWidgets(): array
    {
        return [
            // Time Period Filter (sort: 1)
            TimePeriodFilter::class,
            
            // Main Overview Statistics - Full width (sort: 2)
            \App\Filament\Widgets\OverviewStatsWidget::class,
            
            // Row 1: Chart widgets - Full width for better visibility
            \App\Filament\Widgets\ApplicantsOverviewWidget::class,
            \App\Filament\Widgets\ContractsOverviewWidget::class,
            
            // Row 2: Content-heavy widgets - Full width for better space utilization
            \App\Filament\Widgets\ProjectsOverviewWidget::class,
            \App\Filament\Widgets\RequestsOverviewWidget::class,
            \App\Filament\Widgets\FoSchedulingOverviewWidget::class,
        ];
    }
    
    public function getColumns(): int|string|array
    {
        return [
            'default' => 1,
            'sm' => 2,
            'md' => 2,
            'lg' => 3,
            'xl' => 4,
            '2xl' => 4,
        ];
    }
}