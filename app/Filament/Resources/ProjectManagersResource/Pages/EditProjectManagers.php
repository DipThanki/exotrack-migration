<?php

namespace App\Filament\Resources\ProjectManagersResource\Pages;

use App\Filament\Resources\ProjectManagersResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProjectManagers extends EditRecord
{
    protected static string $resource = ProjectManagersResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $data;
    }

    protected function afterSave(): void
    {
        // Update role
        // $this->record->syncRoles([$this->data['role']]);
    }
}
