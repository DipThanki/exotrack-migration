<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use App\Models\SchedulingSheet;
use App\Models\Request;
use App\Filament\Traits\HasTimePeriodFilter;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FoSchedulingOverviewWidget extends Widget
{
    use HasTimePeriodFilter;
    
    protected static ?int $sort = 7;
    
    public function getColumnSpan(): string|array|int
    {
        return 'full';
    }
    protected static string $view = 'filament.widgets.fo-scheduling-overview';
    protected $listeners = ['timePeriodUpdated' => '$refresh'];
    
    public function getViewData(): array
    {
        $dates = $this->getFilterDates();
        
        // Base query with date filtering
        $baseQuery = SchedulingSheet::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        // FO scheduling metrics
        $foMetrics = $this->getFoMetrics($dates);
        
        // Schedule status distribution
        $statusDistribution = $this->getStatusDistribution($dates);
        
        // Recent scheduling activity
        $recentActivity = $this->getRecentActivity();
        
        // Performance indicators
        $performanceIndicators = $this->getPerformanceIndicators($dates);
        
        // Top performing FOs
        $topFOs = $this->getTopPerformingFOs($dates);
        
        return [
            'totalSchedules' => $baseQuery->count(),
            'foMetrics' => $foMetrics,
            'statusDistribution' => $statusDistribution,
            'recentActivity' => $recentActivity,
            'performanceIndicators' => $performanceIndicators,
            'topFOs' => $topFOs,
        ];
    }
    
    private function getFoMetrics($dates): array
    {
        $baseQuery = SchedulingSheet::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        // Count unique FO numbers (not fo_sheet which doesn't exist, use fo_number)
        $uniqueFOs = $baseQuery->distinct('fo_number')->count('fo_number');
        
        // Count completed schedules (use processing_status, not status)
        $completedSchedules = $baseQuery->where('processing_status', 'Completed')->count();
        
        // Count pending schedules
        $pendingSchedules = $baseQuery->where('processing_status', 'Sent to Secretariat')->count();
        
        // Calculate average completion rate
        $totalSchedules = $baseQuery->count();
        $completionRate = $totalSchedules > 0 ? round(($completedSchedules / $totalSchedules) * 100, 1) : 0;
        
        // Count schedules with linked requests
        $schedulesWithRequests = $baseQuery->whereHas('requests')->count();
        
        return [
            'uniqueFOs' => $uniqueFOs,
            'completedSchedules' => $completedSchedules,
            'pendingSchedules' => $pendingSchedules,
            'completionRate' => $completionRate,
            'schedulesWithRequests' => $schedulesWithRequests,
            'totalSchedules' => $totalSchedules,
        ];
    }
    
    private function getStatusDistribution($dates): array
    {
        $baseQuery = SchedulingSheet::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        $statusCounts = $baseQuery
            ->select('processing_status', DB::raw('count(*) as count'))
            ->groupBy('processing_status')
            ->pluck('count', 'processing_status')
            ->toArray();
        
        $total = array_sum($statusCounts);
        
        $statuses = [];
        foreach ($statusCounts as $status => $count) {
            $statuses[] = [
                'status' => $status,
                'count' => $count,
                'percentage' => $total > 0 ? round(($count / $total) * 100, 1) : 0,
                'color' => $this->getStatusColor($status),
            ];
        }
        
        // Sort by count descending
        usort($statuses, fn($a, $b) => $b['count'] <=> $a['count']);
        
        return $statuses;
    }
    
    private function getRecentActivity(): array
    {
        return SchedulingSheet::query()
            ->withCount('requests')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($schedule) {
                return [
                    'id' => $schedule->id,
                    'fo_sheet' => $schedule->fo_number, // Use fo_number instead of fo_sheet
                    'status' => $schedule->processing_status,
                    'requests_count' => $schedule->requests_count ?? 0,
                    'created_at' => $schedule->created_at,
                    'color' => $this->getStatusColor($schedule->processing_status),
                ];
            })
            ->toArray();
    }
    
    private function getPerformanceIndicators($dates): array
    {
        $currentPeriod = SchedulingSheet::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        // Calculate previous period for comparison
        $start = $dates['start'] ? Carbon::parse($dates['start']) : Carbon::now()->subDays(30);
        $end = $dates['end'] ? Carbon::parse($dates['end']) : Carbon::now();
        $periodLength = $start->diffInDays($end);
        
        $previousStart = $start->copy()->subDays($periodLength);
        $previousEnd = $start->copy()->subDay();
        
        $previousPeriod = SchedulingSheet::whereDate('created_at', '>=', $previousStart)
            ->whereDate('created_at', '<=', $previousEnd);
        
        $currentCount = $currentPeriod->count();
        $previousCount = $previousPeriod->count();
        
        $currentCompleted = $currentPeriod->where('processing_status', 'Completed')->count();
        $previousCompleted = $previousPeriod->where('processing_status', 'Completed')->count();
        
        return [
            'schedulesGrowth' => $this->calculateGrowthRate($currentCount, $previousCount),
            'completionGrowth' => $this->calculateGrowthRate($currentCompleted, $previousCompleted),
            'currentCount' => $currentCount,
            'previousCount' => $previousCount,
        ];
    }
    
    private function getTopPerformingFOs($dates): array
    {
        $baseQuery = SchedulingSheet::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        $topFOs = $baseQuery
            ->select(
                'fo_number',
                DB::raw('count(*) as total_schedules'),
                DB::raw('count(case when processing_status = "Completed" then 1 end) as completed_schedules'),
                DB::raw('round((count(case when processing_status = "Completed" then 1 end) / count(*)) * 100, 1) as completion_rate')
            )
            ->groupBy('fo_number')
            ->orderByDesc('completion_rate')
            ->orderByDesc('completed_schedules')
            ->take(5)
            ->get()
            ->toArray();
        
        return $topFOs;
    }
    
    private function calculateGrowthRate($current, $previous): float
    {
        if ($previous == 0) {
            return $current > 0 ? 100 : 0;
        }
        
        return round((($current - $previous) / $previous) * 100, 1);
    }
    
    private function getStatusColor($status): string
    {
        return match(strtolower($status)) {
            'sent to secretariat' => '#F59E0B',
            'under review' => '#3B82F6',
            'coordinator final validation' => '#8B5CF6',
            'ministerial review' => '#6366F1',
            'approved' => '#10B981',
            'completed' => '#059669',
            'cancelled', 'canceled' => '#EF4444',
            default => '#6B7280',
        };
    }
}
