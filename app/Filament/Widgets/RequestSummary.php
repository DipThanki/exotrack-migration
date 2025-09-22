<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\User;

class RequestSummary extends BaseWidget
{
    protected function getStats(): array
    {
        return [
            // Stat::make('Total Request', 0)
            //     ->icon('heroicon-o-clipboard-document'),

            // Stat::make('Pending Request', 0)
            //     ->icon('heroicon-o-clock'),

            // Stat::make('Rejected Request', 0)
            //     ->icon('heroicon-o-x-circle')
            //     ->color('danger'),

            // Stat::make('Approved Request', 0)
            //     ->icon('heroicon-o-check-circle')
            //     ->color('success'),
        ];
    }
}
