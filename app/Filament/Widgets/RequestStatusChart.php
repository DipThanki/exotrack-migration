<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Models\RequestEntity;
use App\Models\Project;
use App\Filament\Traits\HasTimePeriodFilter;

class RequestStatusChart extends ChartWidget
{
    use HasTimePeriodFilter;
    protected static ?int $sort = 3;
    protected $listeners = ['timePeriodUpdated' => '$refresh'];

    public function getHeading(): ?string
    {
        return __('admin.request_status_distribution');
    }

    protected function getData(): array
    {
        $dates = $this->getFilterDates();
        
        $query = Request::query();
        
        if ($dates['start'] && $dates['end']) {
            $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
        }
        
        $completed = $query->where('current_status', 'Completed')->count();
        $in_progress = $query->whereIn('current_status', [
            'Coordinator Review', 'Financial Review', 'FO Preparation',
            'Transmission to Secretariat', 'Coordinator Final Validation', 'Ministerial Review', 'Title Generation'
        ])->count();
        $rejected = $query->where('current_status', 'Rejected')->count();
        $pending = $query->where('current_status', 'Secretariat Review')->count();

        return [
            'datasets' => [
                [
                    'label' => __('admin.request_status'),
                    'data' => [$completed, $in_progress, $rejected, $pending],
                    'backgroundColor' => ['#34D399', '#FBBF24', '#EF4444', '#D1D5DB'],
                ],
            ],
            'labels' => [__('admin_extended.completed'), __('admin_extended.in_progress'), __('admin_extended.rejected'), __('admin_extended.pending')],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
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
                    'position' => 'bottom',
                    'labels' => [
                        'padding' => 20,
                    ],
                ],
            ],
        ];
    }
}
