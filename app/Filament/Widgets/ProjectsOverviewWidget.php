<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use App\Models\Project;
use App\Models\Contract;
use App\Models\Request;
use App\Filament\Traits\HasTimePeriodFilter;
use Illuminate\Support\Facades\DB;

class ProjectsOverviewWidget extends Widget
{
    use HasTimePeriodFilter;
    
    protected static ?int $sort = 4;
    
    public function getColumnSpan(): string|array|int
    {
        return 'full';
    }
    protected $listeners = ['timePeriodUpdated' => '$refresh'];
    protected static string $view = 'filament.widgets.projects-overview';
    
    protected function getViewData(): array
    {
        $dates = $this->getFilterDates();
        
        return [
            'stats' => $this->getProjectStats($dates),
            'statusDistribution' => $this->getStatusDistribution($dates),
            'currencyBreakdown' => $this->getCurrencyBreakdown($dates),
            'topProjects' => $this->getTopProjects($dates),
        ];
    }
    
    private function getProjectStats($dates): array
    {
        $query = Project::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        $totalProjects = $query->count();
        $totalValue = $query->sum('amount');
        $avgProjectValue = $totalProjects > 0 ? $totalValue / $totalProjects : 0;
        
        // Get projects with contracts
        $projectsWithContracts = $query->whereHas('contracts')->count();
        $contractRate = $totalProjects > 0 ? ($projectsWithContracts / $totalProjects) * 100 : 0;
        
        // Get projects with active requests
        $projectsWithRequests = $query->whereHas('requests')->count();
        $requestRate = $totalProjects > 0 ? ($projectsWithRequests / $totalProjects) * 100 : 0;
        
        return [
            'total_projects' => $totalProjects,
            'total_value' => $totalValue,
            'avg_value' => $avgProjectValue,
            'contract_rate' => round($contractRate, 1),
            'request_rate' => round($requestRate, 1),
            'projects_with_contracts' => $projectsWithContracts,
            'projects_with_requests' => $projectsWithRequests,
        ];
    }
    
    private function getStatusDistribution($dates): array
    {
        $query = Project::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        $distribution = $query->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();
            
        // Ensure we have all status types
        $statuses = ['draft', 'publish', 'completed'];
        $result = [];
        
        foreach ($statuses as $status) {
            $result[$status] = $distribution[$status] ?? 0;
        }
        
        return $result;
    }
    
    private function getCurrencyBreakdown($dates): array
    {
        $query = Project::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        return $query->select('currency', 
                DB::raw('count(*) as count'), 
                DB::raw('sum(amount) as total_amount'),
                DB::raw('avg(amount) as avg_amount'))
            ->groupBy('currency')
            ->get()
            ->map(function ($item) {
                return [
                    'currency' => $item->currency,
                    'count' => $item->count,
                    'total_amount' => $item->total_amount,
                    'avg_amount' => round($item->avg_amount, 2),
                ];
            })
            ->keyBy('currency')
            ->toArray();
    }
    
    private function getTopProjects($dates): array
    {
        $query = Project::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        return $query->with('user')
            ->orderBy('amount', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($project) {
                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'amount' => $project->amount,
                    'currency' => $project->currency,
                    'applicant' => $project->user->name ?? __('admin_extended.unknown'),
                    'status' => $project->status,
                    'created_at' => $project->created_at,
                    'contracts_count' => $project->contracts()->count(),
                    'requests_count' => $project->requests()->count(),
                ];
            })
            ->toArray();
    }
}
