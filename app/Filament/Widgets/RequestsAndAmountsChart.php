<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use App\Models\RequestEntity;
use App\Models\Project;
use Illuminate\Support\Str;
use App\Filament\Traits\HasTimePeriodFilter;

class RequestsAndAmountsChart extends ChartWidget
{
    use HasTimePeriodFilter;
    protected static ?int $sort = 9;
    protected $listeners = ['timePeriodUpdated' => '$refresh'];

    public function getColumnSpan(): string | array | int
    {
        return 'full';
    }

    public function getHeading(): ?string
    {
        return __('admin.requests_amounts_by_province');
    }

    protected function getData(): array
    {
        $dates = $this->getFilterDates();
        
        $query = Project::with(['requests.entities']);
        if ($dates['start'] && $dates['end']) {
            $query->whereHas('requests', function ($query) use ($dates) {
                $query->whereBetween('created_at', [$dates['start'], $dates['end']]);
            });
        }
        
        $projects = $query->get();

        $labels = [];
        $requestCounts = [];
        $totalAmounts = [];

        foreach ($projects as $project) {
            $labels[] = Str::limit($project->name, 10);
            $requests = $project->requests;
            $requestCounts[] = $requests->count();
            $total = $requests->flatMap(fn($req) => $req->entities)->sum('vat_included');
            $totalAmounts[] = $total;
        }

        return [
            'datasets' => [
                [
                    'label' => __('admin.number_of_requests'),
                    'data' => $requestCounts,
                    'backgroundColor' => '#60A5FA',
                    'yAxisID' => 'y1',
                ],
                [
                    'label' => __('admin.amount_covered'),
                    'data' => $totalAmounts,
                    'backgroundColor' => '#34D399',
                    'yAxisID' => 'y2',
                ],
            ],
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
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'top',
                ],
            ],
            'scales' => [
                'y1' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'left',
                    'title' => ['display' => true, 'text' => __('admin.number_of_requests')],
                ],
                'y2' => [
                    'type' => 'linear',
                    'display' => true,
                    'position' => 'right',
                    'title' => ['display' => true, 'text' => __('admin.amount_covered')],
                    'grid' => ['drawOnChartArea' => false],
                ],
            ],
        ];
    }
}
