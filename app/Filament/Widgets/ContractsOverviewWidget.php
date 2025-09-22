<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Contract;
use App\Models\Project;
use App\Models\Request;
use App\Filament\Traits\HasTimePeriodFilter;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ContractsOverviewWidget extends ChartWidget
{
    use HasTimePeriodFilter;
    
    protected static ?int $sort = 5;
    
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
        return __('admin_extended.contract_signing_trends');
    }
    
    public function getDescription(): ?string
    {
        return __('admin_extended.track_contract_creation');
    }
    
    protected function getData(): array
    {
        $dates = $this->getFilterDates();
        $period = $this->getSelectedPeriod();
        
        // Get contract data over time
        $contractData = $this->getContractTrendData($dates, $period);
        
        return [
            'datasets' => [
                [
                    'label' => __('admin_extended.contracts_signed'),
                    'data' => $contractData['contracts'],
                    'borderColor' => '#8B5CF6',
                    'backgroundColor' => 'rgba(139, 92, 246, 0.1)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => '#8B5CF6',
                    'pointBorderColor' => '#FFFFFF',
                    'pointRadius' => 4,
                ],
                [
                    'label' => __('admin_extended.contract_value_k'),
                    'data' => $contractData['values'],
                    'borderColor' => '#10B981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.1)',
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => '#10B981',
                    'pointBorderColor' => '#FFFFFF',
                    'pointRadius' => 4,
                    'yAxisID' => 'y1',
                ],
            ],
            'labels' => $contractData['labels'],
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
                        'font' => [
                            'size' => 12,
                        ],
                    ],
                ],
                'tooltip' => [
                    'backgroundColor' => 'rgba(0, 0, 0, 0.8)',
                    'titleColor' => '#fff',
                    'bodyColor' => '#fff',
                    'borderColor' => 'rgba(255, 255, 255, 0.1)',
                    'borderWidth' => 1,
                    'cornerRadius' => 6,
                    'displayColors' => true,
                    'callbacks' => [
                        'label' => "function(context) {
                            let label = context.dataset.label || '';
                            if (label) {
                                label += ': ';
                            }
                            if (context.dataset.label.includes('Value')) {
                                label += new Intl.NumberFormat().format(context.parsed.y * 1000);
                            } else {
                                label += context.parsed.y;
                            }
                            return label;
                        }"
                    ]
                ],
            ],
            'scales' => [
                'y' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'left',
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => __('admin_extended.number_of_contracts'),
                        'color' => '#8B5CF6',
                        'font' => ['size' => 12],
                    ],
                    'grid' => [
                        'color' => 'rgba(139, 92, 246, 0.1)',
                    ],
                    'ticks' => [
                        'color' => '#8B5CF6',
                    ],
                ],
                'y1' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'right',
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => __('admin_extended.contract_value_thousands'),
                        'color' => '#10B981',
                        'font' => ['size' => 12],
                    ],
                    'grid' => [
                        'drawOnChartArea' => false,
                    ],
                    'ticks' => [
                        'color' => '#10B981',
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
    
    private function getContractTrendData($dates, $period): array
    {
        $labels = [];
        $contractsData = [];
        $valuesData = [];
        
        $start = $dates['start'] ? Carbon::parse($dates['start']) : Carbon::now()->subDays(30);
        $end = $dates['end'] ? Carbon::parse($dates['end']) : Carbon::now();
        
        // Generate time periods based on filter
        $intervals = $this->generateIntervals($start, $end, $period);
        
        foreach ($intervals as $interval) {
            $labels[] = $interval['label'];
            
            // Count contracts signed in this interval
            $contracts = Contract::whereBetween('created_at', [$interval['start'], $interval['end']])
                ->count();
                
            $contractsData[] = $contracts;
            
            // Sum contract values in this interval (divide by 1000 for display)
            $totalValue = Contract::whereBetween('created_at', [$interval['start'], $interval['end']])
                ->sum('amount');
                
            $valuesData[] = $totalValue / 1000; // Convert to thousands for better chart display
        }
        
        return [
            'labels' => $labels,
            'contracts' => $contractsData,
            'values' => $valuesData,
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
                    'week' => 'W' . $current->weekOfYear,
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