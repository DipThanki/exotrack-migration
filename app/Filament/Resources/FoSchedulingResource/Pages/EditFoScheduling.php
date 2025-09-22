<?php

namespace App\Filament\Resources\FoSchedulingResource\Pages;

use App\Filament\Resources\FoSchedulingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditFoScheduling extends EditRecord
{
    protected static string $resource = FoSchedulingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load the current request IDs for this scheduling sheet
        $data['request_ids'] = $this->record->requests()->pluck('requests.id')->toArray();
        
        return $data;
    }

    protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record, array $data): \Illuminate\Database\Eloquent\Model
    {
        // Extract request IDs from the form data
        $requestIds = $data['request_ids'] ?? [];
        unset($data['request_ids']);

        // Update the scheduling sheet
        $record->update($data);

        // Sync the selected requests
        $record->requests()->sync($requestIds);
        
        // Recalculate totals based on attached requests
        $record->calculateTotals();

        return $record;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return 'FO Scheduling updated successfully!';
    }
}
