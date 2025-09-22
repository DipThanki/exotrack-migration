<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Request;
use App\Models\SchedulingSheet;

class PerformanceOptimizationService
{
    public static function getCachedRequestStats($dates, $cacheMinutes = 5)
    {
        $cacheKey = 'request_stats_' . md5(serialize($dates));
        
        return Cache::remember($cacheKey, $cacheMinutes * 60, function() use ($dates) {
            return self::calculateRequestStats($dates);
        });
    }
    
    public static function getCachedSchedulingStats($dates, $cacheMinutes = 5)
    {
        $cacheKey = 'scheduling_stats_' . md5(serialize($dates));
        
        return Cache::remember($cacheKey, $cacheMinutes * 60, function() use ($dates) {
            return self::calculateSchedulingStats($dates);
        });
    }
    
    private static function calculateRequestStats($dates)
    {
        $query = Request::query()
            ->when($dates['start'], fn($query) => 
                $query->whereDate('requests.created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('requests.created_at', '<=', $dates['end']));
        
        // Single comprehensive query for all stats
        $stats = $query
            ->leftJoin('request_entities', 'requests.id', '=', 'request_entities.request_id')
            ->selectRaw('
                COUNT(DISTINCT requests.id) as total_requests,
                COUNT(DISTINCT CASE WHEN requests.current_status = "Completed" THEN requests.id END) as completed_requests,
                COUNT(DISTINCT CASE WHEN requests.current_status != "Completed" 
                    AND requests.created_at < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN requests.id END) as overdue_requests,
                SUM(COALESCE(request_entities.quantity, 0) * COALESCE(request_entities.unit_price, 0)) as total_amount,
                SUM(CASE WHEN requests.current_status = "Completed" THEN 
                    COALESCE(request_entities.quantity, 0) * COALESCE(request_entities.unit_price, 0) 
                    ELSE 0 END) as approved_amount,
                AVG(CASE WHEN requests.current_status = "Completed" THEN 
                    DATEDIFF(requests.updated_at, requests.created_at) END) as avg_processing_days
            ')
            ->first();
            
        // Get status distribution in a separate optimized query
        $statusDistribution = $query
            ->select('current_status', DB::raw('count(*) as count'))
            ->groupBy('current_status')
            ->pluck('count', 'current_status')
            ->toArray();
        
        return [
            'total_requests' => $stats->total_requests ?? 0,
            'completed_requests' => $stats->completed_requests ?? 0,
            'overdue_requests' => $stats->overdue_requests ?? 0,
            'total_amount' => $stats->total_amount ?? 0,
            'approved_amount' => $stats->approved_amount ?? 0,
            'avg_processing_days' => round($stats->avg_processing_days ?? 0, 1),
            'status_distribution' => $statusDistribution,
        ];
    }
    
    private static function calculateSchedulingStats($dates)
    {
        $query = SchedulingSheet::query()
            ->when($dates['start'], fn($query) => 
                $query->whereDate('created_at', '>=', $dates['start']))
            ->when($dates['end'], fn($query) => 
                $query->whereDate('created_at', '<=', $dates['end']));
        
        $stats = $query
            ->selectRaw('
                COUNT(*) as total_schedules,
                COUNT(CASE WHEN processing_status = "Completed" THEN 1 END) as completed_schedules,
                COUNT(CASE WHEN processing_status = "Sent to Secretariat" THEN 1 END) as pending_schedules,
                COUNT(DISTINCT fo_number) as unique_fos
            ')
            ->first();
            
        $statusDistribution = $query
            ->select('processing_status', DB::raw('count(*) as count'))
            ->groupBy('processing_status')
            ->pluck('count', 'processing_status')
            ->toArray();
        
        return [
            'total_schedules' => $stats->total_schedules ?? 0,
            'completed_schedules' => $stats->completed_schedules ?? 0,
            'pending_schedules' => $stats->pending_schedules ?? 0,
            'unique_fos' => $stats->unique_fos ?? 0,
            'completion_rate' => $stats->total_schedules > 0 ? 
                round(($stats->completed_schedules / $stats->total_schedules) * 100, 1) : 0,
            'status_distribution' => $statusDistribution,
        ];
    }
    
    public static function getOptimizedRecentRequests($limit = 5)
    {
        return Request::query()
            ->with(['project:id,name,currency', 'user:id,name'])
            ->leftJoin('request_entities', 'requests.id', '=', 'request_entities.request_id')
            ->select(
                'requests.*',
                DB::raw('SUM(COALESCE(request_entities.quantity, 0) * COALESCE(request_entities.unit_price, 0)) as calculated_amount')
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
            ->take($limit)
            ->get();
    }
    
    public static function getOptimizedRecentSchedules($limit = 5)
    {
        return SchedulingSheet::query()
            ->withCount('requests')
            ->latest()
            ->take($limit)
            ->get();
    }
    
    public static function clearPerformanceCaches()
    {
        Cache::forget('request_stats_*');
        Cache::forget('scheduling_stats_*');
    }
}
