<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;

class NotificationWidget extends Widget
{
    protected static string $view = 'filament.widgets.notification-widget';
    
    protected static bool $isLazy = false;
    
    protected int | string | array $columnSpan = 'full';
    
    public static function canView(): bool
    {
        return auth()->check();
    }
}
