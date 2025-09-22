<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\User;
use App\Models\Project;
use App\Models\Request;
use App\Filament\Traits\HasTimePeriodFilter;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ApplicantsOverviewWidget extends ChartWidget
{
    use HasTimePeriodFilter;
    
    protected static ?int $sort = 3;
    
    public function getColumnSpan(): string|array|int
    {
        return [
            'default' => 'full',
            'sm' => 'full',
            'md' => 'full',
            'lg' => 2,
            'xl' => 2,
            '2xl' => 2,
        ];
    }
    
    protected $listeners = ['timePeriodUpdated' => '$refresh'];
    public function getHeading(): string
    {
        return __('admin_extended.applicants_activity_trends');
    }
    
    public function getDescription(): ?string
    {
        return __('admin_extended.track_new_applicant_registrations');
    }
    
    protected function getData(): array
    {
        $dates = $this->getFilterDates();
        $period = $this->getSelectedPeriod();
        
        // Get time series data based on period
        $data = $this->getTimeSeriesData($dates, $period);
        
        return [
            'datasets' => [
                [
                    'label' => __('admin_extended.new_applicants'),
                    'data' => $data['applicants'],
                    'borderColor' => '#3B82F6',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'fill' => true,
                    'tension' => 0.4,
                ],
                [
                    'label' => __('admin_extended.active_applicants'),
                    'data' => $data['active_applicants'],
                    'borderColor' => '#10B981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true,
                    'tension' => 0.4,
                ],
                [
                    'label' => __('admin_extended.projects_created'),
                    'data' => $data['projects'],
                    'borderColor' => '#F59E0B',
                    'backgroundColor' => 'rgba(245, 158, 11, 0.1)',
                    'fill' => true,
                    'tension' => 0.4,
                ],
            ],
            'labels' => $data['labels'],
        ];
    }
    
    protected function getType(): string
    {
        return 'line';
    }
    
    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'responsive' => true,
            'interaction' => [
                'intersect' => false,
                'mode' => 'index',
            ],
            'plugins' => [
                'legend' => [
                    'position' => 'top',
                    'labels' => [
                        'usePointStyle' => true,
                        'padding' => 20,
                    ],
                ],
                'tooltip' => [
                    'backgroundColor' => 'rgba(0, 0, 0, 0.8)',
                    'titleColor' => '#fff',
                    'bodyColor' => '#fff',
                    'borderColor' => 'rgba(255, 255, 255, 0.1)',
                    'borderWidth' => 1,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'grid' => [
                        'color' => 'rgba(0, 0, 0, 0.05)',
                    ],
                    'ticks' => [
                        'color' => '#6B7280',
                    ],
                ],
                'x' => [
                    'grid' => [
                        'color' => 'rgba(0, 0, 0, 0.05)',
                    ],
                    'ticks' => [
                        'color' => '#6B7280',
                    ],
                ],
            ],
        ];
    }
    
    private function getTimeSeriesData($dates, $period): array
    {
        $labels = [];
        $applicantsData = [];
        $activeApplicantsData = [];
        $projectsData = [];
        
        $start = $dates['start'] ? Carbon::parse($dates['start']) : Carbon::now()->subDays(30);
        $end = $dates['end'] ? Carbon::parse($dates['end']) : Carbon::now();
        
        // Generate time periods based on filter
        $intervals = $this->generateIntervals($start, $end, $period);
        
        foreach ($intervals as $interval) {
            $labels[] = $interval['label'];
            
            // Count new applicants in this interval
            $newApplicants = User::where('type', 'user')
                ->whereNull('role')
                ->whereBetween('created_at', [$interval['start'], $interval['end']])
                ->count();
                
            $applicantsData[] = $newApplicants;
            
            // Count active applicants (those who created projects in this interval)
            $activeApplicants = User::where('type', 'user')
                ->whereNull('role')
                ->whereHas('projects', function ($query) use ($interval) {
                    $query->whereBetween('created_at', [$interval['start'], $interval['end']]);
                })
                ->count();
                
            $activeApplicantsData[] = $activeApplicants;
            
            // Count projects created in this interval
            $projects = Project::whereBetween('created_at', [$interval['start'], $interval['end']])
                ->count();
                
            $projectsData[] = $projects;
        }
        
        return [
            'labels' => $labels,
            'applicants' => $applicantsData,
            'active_applicants' => $activeApplicantsData,
            'projects' => $projectsData,
        ];
    }
    
    private function generateIntervals(Carbon $start, Carbon $end, string $period): array
    {
        $intervals = [];
        $current = $start->copy();
        
        while ($current->lessThanOrEqualTo($end)) {
            $intervalEnd = match($period) {
                'day' => $current->copy()->endOfDay(),
                'week' => $current->copy()->endOfWeek(),
                'month' => $current->copy()->endOfMonth(),
                'year' => $current->copy()->endOfYear(),
                default => $current->copy()->endOfDay(),
            };
            
            // Don't go beyond the end date
            if ($intervalEnd->greaterThan($end)) {
                $intervalEnd = $end->copy();
            }
            
            $intervals[] = [
                'start' => $current->copy(),
                'end' => $intervalEnd,
                'label' => match($period) {
                    'day' => $current->format('M j'),
                    'week' => 'Week ' . $current->weekOfYear,
                    'month' => $current->format('M Y'),
                    'year' => $current->format('Y'),
                    default => $current->format('M j'),
                },
            ];
            
            $current = match($period) {
                'day' => $current->addDay(),
                'week' => $current->addWeek(),
                'month' => $current->addMonth(),
                'year' => $current->addYear(),
                default => $current->addDay(),
            };
        }
        
        return $intervals;
    }
}