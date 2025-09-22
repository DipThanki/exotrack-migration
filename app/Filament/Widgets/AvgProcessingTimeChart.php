<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Models\RequestEntity;
use App\Models\Project;
use App\Filament\Traits\HasTimePeriodFilter;

class AvgProcessingTimeChart extends ChartWidget
{
    use HasTimePeriodFilter;
    protected static ?int $sort = 5;
    protected $listeners = ['timePeriodUpdated' => '$refresh'];

    public function getHeading(): ?string
    {
        return __('admin.avg_processing_time_by_entity');
    }

    protected function getData(): array
    {
        $dates = $this->getFilterDates();
        
        $query = Request::query();
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        $requests = $query->get();
        
        $labels = [];
        $averageTimes = [];

        foreach (RequestEntity::all() as $entity) {
            $total = 0;
            $count = 0;
            
            foreach ($requests as $request) {
                if ($request->request_entity_id === $entity->id) {
                    $diff = Carbon::parse($request->created_at)
                        ->diffInDays(Carbon::parse($request->updated_at));
                    $total += $diff;
                    $count++;
                }
            }

            $labels[] = $entity->label;
            $averageTimes[] = $count ? round($total / $count, 2) : 0;
        }

        return [
            'datasets' => [[
                'label' => __('admin.processing_time'),
                'data' => $averageTimes,
                'backgroundColor' => '#60A5FA',
            ]],
            'labels' => $labels,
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
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'title' => [
                        'display' => true,
                        'text' => 'Processing Time (Days)'
                    ],
                ],
                'x' => [
                    'title' => [
                        'display' => true,
                        'text' => 'Entity'
                    ],
                ],
            ],
        ];
    }
}

