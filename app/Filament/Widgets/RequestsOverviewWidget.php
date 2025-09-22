<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use App\Models\Request;
use App\Models\Contract;
use App\Filament\Traits\HasTimePeriodFilter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class RequestsOverviewWidget extends Widget
{
    use HasTimePeriodFilter;
    
    protected static ?int $sort = 6;
    
    public function getColumnSpan(): string|array|int
    {
        return 'full';
    }
    protected static string $view = 'filament.widgets.requests-overview';
    protected $listeners = ['timePeriodUpdated' => '$refresh'];
    
    public function getViewData(): array
    {
        $dates = $this->getFilterDates();
        
        // Base query with date filtering
        $baseQuery = Request::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        // Request status distribution
        $statusDistribution = $this->getStatusDistribution($dates);
        
        // Processing time metrics
        $processingMetrics = $this->getProcessingMetrics($dates);
        
        // Request amount statistics
        $amountStats = $this->getAmountStatistics($dates);
        
        // Recent activity
        $recentActivity = $this->getRecentActivity();
        
        // Performance indicators
        $performanceIndicators = $this->getPerformanceIndicators($dates);
        
        return [
            'totalRequests' => $baseQuery->count(),
            'statusDistribution' => $statusDistribution,
            'processingMetrics' => $processingMetrics,
            'amountStats' => $amountStats,
            'recentActivity' => $recentActivity,
            'performanceIndicators' => $performanceIndicators,
        ];
    }
    
    private function getStatusDistribution($dates): array
    {
        $baseQuery = Request::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        $statusCounts = $baseQuery
            ->select('current_status', DB::raw('count(*) as count'))
            ->groupBy('current_status')
            ->pluck('count', 'current_status')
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
    
    private function getProcessingMetrics($dates): array
    {
        $baseQuery = Request::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        // Calculate average processing time for completed requests (using current_status)
        $completedRequests = $baseQuery
            ->where('current_status', 'Completed')
            ->get();
        
        $totalProcessingTime = 0;
        $processedCount = $completedRequests->count();
        
        foreach ($completedRequests as $request) {
            // Use updated_at as the completion indicator since completed_at doesn't exist
            $processingTime = Carbon::parse($request->created_at)
                ->diffInDays(Carbon::parse($request->updated_at));
            $totalProcessingTime += $processingTime;
        }
        
        $avgProcessingTime = $processedCount > 0 ? 
            round($totalProcessingTime / $processedCount, 1) : 0;
        
        // Count overdue requests (assuming 30 days is the SLA)
        $overdueCount = Request::where('current_status', '!=', 'Completed')
            ->where('created_at', '<', Carbon::now()->subDays(30))
            ->when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']))
            ->count();
        
        return [
            'avgProcessingTime' => $avgProcessingTime,
            'processedCount' => $processedCount,
            'overdueCount' => $overdueCount,
        ];
    }
    
    private function getAmountStatistics($dates): array
    {
        // Use optimized single query approach to avoid N+1 queries
        $query = Request::query()
            ->when($dates['start'], fn($query) => 
                $query->whereDate('requests.created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('requests.created_at', '<=', $dates['end']))
            ->leftJoin('request_entities', 'requests.id', '=', 'request_entities.request_id')
            ->selectRaw('
                COUNT(DISTINCT requests.id) as request_count,
                SUM(COALESCE(request_entities.tax_amount, 0)) as total_amount,
                SUM(CASE WHEN requests.current_status = "Completed" THEN 
                    COALESCE(request_entities.tax_amount, 0) 
                    ELSE 0 END) as approved_amount
            ')
            ->first();
        
        $requestCount = $query->request_count ?? 0;
        $totalAmount = $query->total_amount ?? 0;
        $approvedAmount = $query->approved_amount ?? 0;
        
        return [
            'totalAmount' => $totalAmount,
            'avgAmount' => $requestCount > 0 ? round($totalAmount / $requestCount, 2) : 0,
            'approvedAmount' => $approvedAmount,
            'approvalRate' => $totalAmount > 0 ? 
                round(($approvedAmount / $totalAmount) * 100, 1) : 0,
        ];
    }
    
    private function getRecentActivity(): array
    {
        // Use optimized query with calculated tax amounts
        $recentRequests = Request::query()
            ->with(['project:id,name', 'contract:id'])
            ->leftJoin('request_entities', 'requests.id', '=', 'request_entities.request_id')
            ->select(
                'requests.*',
                DB::raw('SUM(COALESCE(request_entities.tax_amount, 0)) as calculated_amount')
            )
            ->groupBy(
                'requests.id',
                'requests.current_status',
                'requests.sub_status',
                'requests.user_id',
                'requests.project_id', 
                'requests.contract_id',
                'requests.address_id',
                'requests.unique_id',
                'requests.request_letter',
                'requests.request_unique_number',
                'requests.tax_category',
                'requests.status',
                'requests.created_at',
                'requests.updated_at',
                'requests.deleted_at'
            )
            ->latest('requests.created_at')
            ->take(5)
            ->get();
        
        return $recentRequests->map(function ($request) {
            return [
                'id' => $request->id,
                'status' => $request->current_status,
                'amount' => $request->calculated_amount ?? 0,
                'project_name' => $request->project->name ?? __('admin_extended.na'),
                'created_at' => $request->created_at,
                'color' => $this->getStatusColor($request->current_status),
            ];
        })->toArray();
    }
    
    private function getPerformanceIndicators($dates): array
    {
        $currentPeriod = Request::when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        // Calculate previous period for comparison
        $start = $dates['start'] ? Carbon::parse($dates['start']) : Carbon::now()->subDays(30);
        $end = $dates['end'] ? Carbon::parse($dates['end']) : Carbon::now();
        $periodLength = $start->diffInDays($end);
        
        $previousStart = $start->copy()->subDays($periodLength);
        $previousEnd = $start->copy()->subDay();
        
        $previousPeriod = Request::whereDate('created_at', '>=', $previousStart)
            ->whereDate('created_at', '<=', $previousEnd);
        
        $currentCount = $currentPeriod->count();
        $previousCount = $previousPeriod->count();
        
        $currentApproved = $currentPeriod->where('current_status', 'Completed')->count();
        $previousApproved = $previousPeriod->where('current_status', 'Completed')->count();
        
        return [
            'requestsGrowth' => $this->calculateGrowthRate($currentCount, $previousCount),
            'approvalsGrowth' => $this->calculateGrowthRate($currentApproved, $previousApproved),
            'currentCount' => $currentCount,
            'previousCount' => $previousCount,
        ];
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
            // Initial statuses
            'secretariat review' => '#F59E0B',
            'pending' => '#F59E0B',
            
            // In progress statuses
            'coordinator review' => '#3B82F6',
            'financial review' => '#3B82F6',
            'fo preparation' => '#8B5CF6',
            'transmission to secretariat' => '#6366F1',
            'coordinator final validation' => '#8B5CF6',
            'ministerial review' => '#6366F1',
            'title generation' => '#10B981',
            'in_progress' => '#3B82F6',
            'processing' => '#3B82F6',
            
            // Final statuses
            'completed' => '#10B981',
            'approved' => '#10B981',
            'rejected' => '#EF4444',
            
            default => '#6B7280',
        };
    }
}
