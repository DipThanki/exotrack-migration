<?php

namespace App\Filament\Resources\FoSchedulingResource\Pages;

use App\Filament\Resources\FoSchedulingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListFoSchedulings extends ListRecords
{
    protected static string $resource = FoSchedulingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Add New FO')
                ->icon('heroicon-o-plus'),
        ];
    }
}
