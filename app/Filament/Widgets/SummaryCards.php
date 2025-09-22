<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Models\RequestEntity;
use App\Models\Project;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Filament\Traits\HasTimePeriodFilter;

class SummaryCards extends BaseWidget
{
    use HasTimePeriodFilter;
    protected static ?int $sort = 2;
    protected $listeners = ['timePeriodUpdated' => '$refresh'];

    protected function getStats(): array
    {
        $dates = $this->getFilterDates();
        $currentPeriod = $this->getSelectedPeriod();
        $showTrends = $currentPeriod !== 'all';
        
        // Apply time filter to applicants
        $applicantsQuery = User::whereNull('role');
        if ($dates['start'] && $dates['end']) {
            $applicantsQuery->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        $applicants = $applicantsQuery->count();
        // Apply time filter to validators  
        $validatorsQuery = User::whereNotNull('role');
        if ($dates['start'] && $dates['end']) {
            $validatorsQuery->whereDate('created_at', '>=', date('Y-m-d', strtotime($dates['start'])))
                            ->whereDate('created_at', '<=', date('Y-m-d', strtotime($dates['end'])));
        }
        $validators = $validatorsQuery->count();
        // Apply time filter to requests
        $requestsQuery = Request::query();
        if ($dates['start'] && $dates['end']) {
            $requestsQuery->whereDate('created_at', '>=', date('Y-m-d', strtotime($dates['start'])))
                            ->whereDate('created_at', '<=', date('Y-m-d', strtotime($dates['end'])));
        }
        $requests = $requestsQuery->count();
        
        // Calculate changes from previous period for trend indicators (only if not 'all' period)
        $previousApplicants = 0;
        $previousValidators = 0;
        $previousRequests = 0;
        
        if ($showTrends) {
            $previousDates = $this->getPreviousPeriodDates();
            if ($previousDates['start'] && $previousDates['end']) {
                $previousApplicants = User::whereNull('role')
                    ->whereDate('created_at', '>=', date('Y-m-d', strtotime($previousDates['start'])))
                    ->whereDate('created_at', '<=', date('Y-m-d', strtotime($previousDates['end'])))
                    ->count();
                $previousValidators = User::whereNotNull('role')
                    ->whereDate('created_at', '>=', date('Y-m-d', strtotime($previousDates['start'])))
                    ->whereDate('created_at', '<=', date('Y-m-d', strtotime($previousDates['end'])))
                    ->count();
                $previousRequests = Request::whereDate('created_at', '>=', date('Y-m-d', strtotime($previousDates['start'])))
                    ->whereDate('created_at', '<=', date('Y-m-d', strtotime($previousDates['end'])))
                    ->count();
            }
        }

        return [
            Stat::make(__('admin.applicants'), $applicants)
                ->description($this->getDescriptionWithTrend(__('admin.new_applicants'), $applicants, $previousApplicants))
                ->descriptionIcon($this->getTrendIcon($applicants, $previousApplicants))
                ->color($this->getTrendColor($applicants, $previousApplicants))
                ->icon('heroicon-o-users'),

            Stat::make(__('admin.validators'), $validators)
                ->description($this->getDescriptionWithTrend(__('admin.new_validators'), $validators, $previousValidators))
                ->descriptionIcon($this->getTrendIcon($validators, $previousValidators))
                ->color($this->getTrendColor($validators, $previousValidators))
                ->icon('heroicon-o-check-circle'),

            Stat::make(__('admin.requests'), $requests)
                ->description($this->getDescriptionWithTrend(__('admin.new_requests'), $requests, $previousRequests))
                ->descriptionIcon($this->getTrendIcon($requests, $previousRequests))
                ->color($this->getTrendColor($requests, $previousRequests))
                ->icon('heroicon-o-document-text'),
        ];
    }
    
    private function getPreviousPeriodDates(): array
    {
        $currentPeriod = $this->getSelectedPeriod();
        
        return match ($currentPeriod) {
            'day' => [
                'start' => date('Y-m-d', strtotime(now()->clone()->subDay()->startOfDay())),
                'end' => date('Y-m-d', strtotime(now()->clone()->subDay()->endOfDay()))
            ],
            'week' => [
                'start' => date('Y-m-d', strtotime(now()->clone()->subWeek()->startOfWeek())),
                'end' => date('Y-m-d', strtotime(now()->clone()->subWeek()->endOfWeek()))
            ],
            'month' => [
                'start' => date('Y-m-d', strtotime(now()->clone()->subMonth()->startOfMonth())),
                'end' => date('Y-m-d', strtotime(now()->clone()->subMonth()->endOfMonth()))
            ],
            'year' => [
                'start' => date('Y-m-d', strtotime(now()->clone()->subYear()->startOfYear())),
                'end' => date('Y-m-d', strtotime(now()->clone()->subYear()->endOfYear()))
            ],
            default => ['start' => null, 'end' => null],
        };
    }
    
    private function getDescriptionWithTrend(string $baseDescription, int $current, int $previous): string
    {
        if ($previous === 0) {
            return $baseDescription;
        }
        
        $change = $current - $previous;
        $changeText = $change >= 0 ? "+{$change}" : "{$change}";
        
        return "{$baseDescription} ({$changeText})";
    }
    
    private function getTrendIcon(int $current, int $previous): ?string
    {
        if ($previous === 0) return null;
        
        return $current >= $previous ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down';
    }
    
    private function getTrendColor(int $current, int $previous): string
    {
        if ($previous === 0) return 'gray';
        
        return $current >= $previous ? 'success' : 'danger';
    }
}