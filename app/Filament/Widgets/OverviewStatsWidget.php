<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\User;
use App\Models\Project;
use App\Models\Contract;
use App\Models\Request;
use App\Models\SchedulingSheet;
use App\Filament\Traits\HasTimePeriodFilter;
use Illuminate\Support\Facades\DB;

class OverviewStatsWidget extends BaseWidget
{
    use HasTimePeriodFilter;
    
    protected static ?int $sort = 2;
    
    public function getColumnSpan(): string|array|int
    {
        return 'full';
    }
    protected $listeners = ['timePeriodUpdated' => '$refresh'];

    protected function getStats(): array
    {
        $dates = $this->getFilterDates();
        $currentPeriod = $this->getSelectedPeriod();
        $showTrends = $currentPeriod !== 'all';
        
        // Get total counts
        $applicants = $this->getApplicantsCount($dates);
        $projects = $this->getProjectsCount($dates);
        $contracts = $this->getContractsCount($dates);
        $requests = $this->getRequestsCount($dates);
        $foSheets = $this->getFOSheetsCount($dates);
        
        // Get previous period for trends (only if not 'all' period)
        $prevApplicants = 0;
        $prevProjects = 0;
        $prevContracts = 0;
        $prevRequests = 0;
        $prevFOSheets = 0;
        
        if ($showTrends) {
            $previousDates = $this->getPreviousPeriodDates();
            $prevApplicants = $this->getApplicantsCount($previousDates);
            $prevProjects = $this->getProjectsCount($previousDates);
            $prevContracts = $this->getContractsCount($previousDates);
            $prevRequests = $this->getRequestsCount($previousDates);
            $prevFOSheets = $this->getFOSheetsCount($previousDates);
        }

        return [
            Stat::make(__('admin_extended.applicants'), $applicants)
                ->description($this->getTrendDescription($applicants, $prevApplicants))
                ->descriptionIcon($this->getTrendIcon($applicants, $prevApplicants))
                ->color($this->getTrendColor($applicants, $prevApplicants))
                ->icon('heroicon-o-users')
                ->extraAttributes([
                    'class' => 'bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-950 dark:to-blue-900',
                ]),

            Stat::make(__('admin.projects'), $projects)
                ->description($this->getTrendDescription($projects, $prevProjects))
                ->descriptionIcon($this->getTrendIcon($projects, $prevProjects))
                ->color($this->getTrendColor($projects, $prevProjects))
                ->icon('heroicon-o-building-office')
                ->extraAttributes([
                    'class' => 'bg-gradient-to-br from-green-50 to-green-100 dark:from-green-950 dark:to-green-900',
                ]),

            Stat::make(__('admin.contracts'), $contracts)
                ->description($this->getTrendDescription($contracts, $prevContracts))
                ->descriptionIcon($this->getTrendIcon($contracts, $prevContracts))
                ->color($this->getTrendColor($contracts, $prevContracts))
                ->icon('heroicon-o-document-text')
                ->extraAttributes([
                    'class' => 'bg-gradient-to-br from-purple-50 to-purple-100 dark:from-purple-950 dark:to-purple-900',
                ]),

            Stat::make(__('admin.requests'), $requests)
                ->description($this->getTrendDescription($requests, $prevRequests))
                ->descriptionIcon($this->getTrendIcon($requests, $prevRequests))
                ->color($this->getTrendColor($requests, $prevRequests))
                ->icon('heroicon-o-paper-airplane')
                ->extraAttributes([
                    'class' => 'bg-gradient-to-br from-orange-50 to-orange-100 dark:from-orange-950 dark:to-orange-900',
                ]),

            Stat::make(__('admin_extended.fo_sheets'), $foSheets)
                ->description($this->getTrendDescription($foSheets, $prevFOSheets))
                ->descriptionIcon($this->getTrendIcon($foSheets, $prevFOSheets))
                ->color($this->getTrendColor($foSheets, $prevFOSheets))
                ->icon('heroicon-o-calendar-days')
                ->extraAttributes([
                    'class' => 'bg-gradient-to-br from-indigo-50 to-indigo-100 dark:from-indigo-950 dark:to-indigo-900',
                ]),
        ];
    }

    private function getApplicantsCount($dates): int
    {
        $query = User::where('type', 'user')->whereNull('role');
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        return $query->count();
    }

    private function getProjectsCount($dates): int
    {
        $query = Project::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        return $query->count();
    }

    private function getContractsCount($dates): int
    {
        $query = Contract::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        return $query->count();
    }

    private function getRequestsCount($dates): int
    {
        $query = Request::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        return $query->count();
    }

    private function getFOSheetsCount($dates): int
    {
        $query = SchedulingSheet::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        return $query->count();
    }

    private function getPreviousPeriodDates(): array
    {
        $currentPeriod = $this->getSelectedPeriod();
        
        return match ($currentPeriod) {
            'day' => [
                'start' => now()->clone()->subDay()->startOfDay(),
                'end' => now()->clone()->subDay()->endOfDay()
            ],
            'week' => [
                'start' => now()->clone()->subWeek()->startOfWeek(),
                'end' => now()->clone()->subWeek()->endOfWeek()
            ],
            'month' => [
                'start' => now()->clone()->subMonth()->startOfMonth(),
                'end' => now()->clone()->subMonth()->endOfMonth()
            ],
            'year' => [
                'start' => now()->clone()->subYear()->startOfYear(),
                'end' => now()->clone()->subYear()->endOfYear()
            ],
            default => ['start' => null, 'end' => null],
        };
    }

    private function getTrendDescription(int $current, int $previous): string
    {
        if ($previous === 0) return __('admin_extended.no_previous_data');
        
        $change = $current - $previous;
        $percentage = round(($change / $previous) * 100, 1);
        
        if ($change > 0) {
            return "+{$change} ({$percentage}% " . __('admin_extended.increase') . ")";
        } elseif ($change < 0) {
            return "{$change} ({$percentage}% " . __('admin_extended.decrease') . ")";
        }
        
        return __('admin_extended.no_change');
    }

    private function getTrendIcon(int $current, int $previous): ?string
    {
        if ($previous === 0) return null;
        
        return $current >= $previous 
            ? 'heroicon-m-arrow-trending-up' 
            : 'heroicon-m-arrow-trending-down';
    }

    private function getTrendColor(int $current, int $previous): string
    {
        if ($previous === 0) return 'gray';
        
        return $current >= $previous ? 'success' : 'danger';
    }
}