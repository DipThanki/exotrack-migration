<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Request;
use App\Models\Contract;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Models\RequestEntity;
use App\Models\Project;
use App\Filament\Traits\HasTimePeriodFilter;

class OverdueRequestsChart extends ChartWidget
{
    use HasTimePeriodFilter;
    protected static ?int $sort = 8;
    protected $listeners = ['timePeriodUpdated' => '$refresh'];

    public function getHeading(): ?string
    {
        return __('admin.monthly_contract_submissions');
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
        
        // Query all contracts in the date range
        $query = Contract::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        } else {
            $query->whereBetween('created_at', [$startDate, $endDate]);
        }
        
        $contracts = $query->get();

        // Group by month and count
        $contractsByMonth = $contracts->groupBy(fn($item) => $item->created_at->format('Y-m'))
            ->map(fn($group) => $group->count());

        return [
            'datasets' => [[
                'label' => __('admin.contracts_submitted'),
                'data' => $monthRange->map(fn($month) => $contractsByMonth[$month] ?? 0)->toArray(),
                'backgroundColor' => '#8B5CF6',
                'borderColor' => '#7C3AED',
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
                        'label' => 'function(context) { return context.dataset.label + ": " + context.parsed.y + " contracts"; }',
                    ],
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => 'Number of Contracts Submitted'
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
