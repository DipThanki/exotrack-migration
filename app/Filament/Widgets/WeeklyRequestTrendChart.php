<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Models\RequestEntity;
use App\Models\Project;
use App\Filament\Traits\HasTimePeriodFilter;

class WeeklyRequestTrendChart extends ChartWidget
{
    use HasTimePeriodFilter;
    protected static ?int $sort = 4;
    protected $listeners = ['timePeriodUpdated' => '$refresh'];

    public function getHeading(): ?string
    {
        return __('admin.weekly_request_trend');
    }

    protected function getData(): array
    {
        $dates = $this->getFilterDates();
        $startDate = $dates['start'] ?? now()->subDays(6)->startOfDay();
        $endDate = $dates['end'] ?? now()->endOfDay();

        $dateRange = collect();
        if ($dates['start'] && $dates['end']) {
            $currentDate = $startDate->copy();
            while ($currentDate->lte($endDate)) {
                $dateRange->push($currentDate->format('Y-m-d'));
                $currentDate->addDay();
            }
        } else {
            // Default to last 7 days if no specific period is selected
            $dateRange = collect(range(0, 6))->map(fn($i) => now()->subDays(6 - $i)->format('Y-m-d'));
        }

        $query = Request::query();
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }

        $totalData = $query->get()->groupBy(fn($item) => $item->created_at->format('Y-m-d'))
            ->map(fn($group) => $group->count());

        $completedData = $query->where('current_status', 'Completed')
            ->get()->groupBy(fn($item) => $item->created_at->format('Y-m-d'))
            ->map(fn($group) => $group->count());

        return [
            'datasets' => [
                [
                    'label' => __('admin_extended.total'),
                    'data' => $dateRange->map(fn($date) => $totalData[$date] ?? 0),
                    'borderColor' => '#34D399',
                    'fill' => false,
                ],
                [
                    'label' => __('admin_extended.completed'),
                    'data' => $dateRange->map(fn($date) => $completedData[$date] ?? 0),
                    'borderColor' => '#FBBF24',
                    'fill' => false,
                ],
            ],
            'labels' => $dateRange->toArray(),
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
                    'position' => 'top',
                    'labels' => [
                        'padding' => 20,
                    ],
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => __('admin_extended.number_of_requests')
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => __('admin_extended.date')
                    ],
                ],
            ],
        ];
    }
}
