<?php

namespace App\Filament\Resources\UserRoleResource\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\User;

class UserStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        // Get total validators (users with roles)
        $totalValidators = User::where('type', 'user')->whereNotNull('role')->count();
        
        return [
            Stat::make(__('admin.total_validators'), $totalValidators)
                ->description('Total users with validator roles')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
                
            Stat::make(__('admin.super_admin'), User::role('Super Admin')->count())
                ->color('danger'),
                
            Stat::make(__('admin.secretariat'), User::role('Secretariat')->count())
                ->color('info'),
                
            Stat::make(__('admin.coordinator'), User::role('Coordinator')->count())
                ->color('warning'),
                
            Stat::make(__('admin.financial_authorities'), User::role('Financial Authorities')->count())
                ->color('success'),
                
            Stat::make(__('admin.dtmf_assistant'), User::role('DTMF Assistant')->count())
                ->color('gray'),
                
            Stat::make(__('admin.dtmf_officers'), User::role('DTMF Officers')->count())
                ->color('primary'),
                
            Stat::make(__('admin.dtmf_delegate'), User::role('DTMF Delegate')->count())
                ->color('secondary'),
                
            Stat::make(__('admin.fiscal_advisor'), User::role('Fiscal Advisor')->count())
                ->color('success'),
                
            Stat::make(__('admin.chief_of_staff'), User::role('Chief of Staff')->count())
                ->color('info'),
                
            Stat::make(__('admin.minister_of_finance'), User::role('Minister of Finance')->count())
                ->color('danger'),
                
            Stat::make(__('admin.cspp'), User::role('CSPP')->count())
                ->color('primary'),
        ];
    }
}

