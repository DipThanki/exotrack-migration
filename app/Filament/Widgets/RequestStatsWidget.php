<?php

namespace App\Filament\Widgets;

use App\Models\Request;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RequestStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('admin.pending_requests'), Request::whereNotIn('current_status', ['Completed', 'rejected'])->count()),
            Stat::make(__('admin.completed_requests'), Request::where('current_status', 'Completed')->count()),
            Stat::make(__('admin.rejected_requests'), Request::where('current_status', 'rejected')->count()),
        ];
    }
}

