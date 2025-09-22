<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Models\RequestEntity;
use App\Models\Project;
use App\Filament\Traits\HasTimePeriodFilter;

class AmountsProcessedChart extends ChartWidget
{
    use HasTimePeriodFilter;
    protected static ?int $sort = 7;
    protected $listeners = ['timePeriodUpdated' => '$refresh'];

    public function getHeading(): ?string
    {
        return __('admin.approved_requests_by_month');
    }

    protected function getData(): array
    {
        $dates = $this->getFilterDates();
        
        // Get the date range for months
        if ($dates['start'] && $dates['end']) {
            $startDate = Carbon::parse($dates['start'])->startOfMonth();
            $endDate = Carbon::parse($dates['end'])->endOfMonth();
        } else {
            // Default to last 12 months
            $startDate = now()->subMonths(11)->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        // Generate month range
        $monthRange = collect();
        $currentMonth = $startDate->copy();
        while ($currentMonth->lte($endDate)) {
            $monthRange->push($currentMonth->format('Y-m'));
            $currentMonth->addMonth();
        }
        
        // Query approved (completed) requests
        $query = Request::where('current_status', 'Completed');
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        } else {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }
        
        $approvedRequests = $query->get();

        // Group by month and count
        $requestsByMonth = $approvedRequests->groupBy(fn($item) => $item->created_at->format('Y-m'))
            ->map(fn($group) => $group->count());

        return [
            'datasets' => [[
                'label' => __('admin.approved_requests'),
                'data' => $monthRange->map(fn($month) => $requestsByMonth[$month] ?? 0)->toArray(),
                'backgroundColor' => '#34D399',
                'borderColor' => '#10B981',
                'borderWidth' => 2,
            ]],
            'labels' => $monthRange->map(fn($month) => Carbon::parse($month)->format('M Y'))->toArray(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'maintainAspectRatio' => false,
            'responsive' => true,
            'aspectRatio' => 1,
            'layout' => [
                'padding' => [
                    'top' => 20,
                    'bottom' => 20,
                    'left' => 20,
                    'right' => 20,
                ],
            ],
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                    'labels' => [
                        'padding' => 20,
                    ],
                ],
                'tooltip' => [
                    'callbacks' => [
                        'title' => 'function(context) { return context[0].label; }',
                        'label' => 'function(context) { return context.dataset.label + ": " + context.parsed.y + " requests"; }',
                    ],
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => 'Number of Approved Requests'
                    ],
                    'ticks' => [
                        'stepSize' => 1,
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Month'
                    ],
                ],
            ],
        ];
    }
}
