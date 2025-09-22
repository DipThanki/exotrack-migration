<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Filament\Support\Concerns\EvaluatesClosures;

use Illuminate\Support\Facades\Session;

class TimePeriodFilter extends Widget
{
    use EvaluatesClosures;
    public static function getHeading(): string
    {
        return __('admin.time_period');
    }

    protected static ?int $sort = 1;

    protected static string $view = 'filament.widgets.time-period-filter';

    public $period;

    public function mount(): void
    {
        $this->period = Session::get('dashboard_time_period', 'all');
    }

    public function updatedPeriod(string $period): void
    {
        Session::put('dashboard_time_period', $period);
        $this->dispatch('timePeriodUpdated');
    }

    public static function getSelectedPeriod(): string
    {
        return Session::get('dashboard_time_period', 'all');
    }

    public static function getDefaultState(): string
    {
        return Session::get('dashboard_time_period', 'all');
    }

    public static function getOptions(): array
    {
        return [
            'all' => __('admin.all'),
            'day' => __('admin.today'),
            'week' => __('admin.this_week'),
            'month' => __('admin.this_month'),
            'year' => __('admin.this_year'),
        ];
    }
}
