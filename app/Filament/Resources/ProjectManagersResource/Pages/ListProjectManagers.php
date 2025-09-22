<?php

namespace App\Filament\Resources\ProjectManagersResource\Pages;

use App\Filament\Resources\ProjectManagersResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProjectManagers extends ListRecords
{
    protected static string $resource = ProjectManagersResource::class;
    
    protected function getHeaderActions(): array
    {
        return [
            // Actions\CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [];
    }

    protected function getFooterWidgets(): array
    {
        return [];
    }
}
