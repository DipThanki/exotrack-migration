<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Models\Project;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;
use App\Services\NotificationService;

class EditProject extends EditRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getFormSchema(): array
    {
        return ProjectResource::getWizardFormSchema();
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        // Extract nested data
        $addresses = $data['addresses'] ?? [];
        $contractInfo = $data['contractInfo'] ?? [];
        $contractGallery = $contractInfo['gallery'] ?? [];

        // Clean up the main data array
        unset($data['addresses'], $data['contractInfo']);
        unset($contractInfo['gallery']);

        // Update the main project record
        $record->update($data);

        // Handle addresses - delete old and create new
        $record->addresses()->delete();
        if (!empty($addresses)) {
            $record->addresses()->createMany($addresses);
        }

        // Handle contract info
        if (!empty($contractInfo)) {
            if ($record->contractInfo) {
                // Update existing contract info
                $record->contractInfo->update($contractInfo);
                // Delete old gallery items and create new ones
                $record->contractInfo->gallery()->delete();
                if (!empty($contractGallery)) {
                    foreach ($contractGallery as $file) {
                        $record->contractInfo->gallery()->create(['file' => $file]);
                    }
                }
            } else {
                // Create new contract info
                $contract = $record->contractInfo()->create($contractInfo);
                if (!empty($contractGallery)) {
                    foreach ($contractGallery as $file) {
                        $contract->gallery()->create(['file' => $file]);
                    }
                }
            }
        }

        // Send project update notification
        NotificationService::sendProjectNotification(
            'project_updated',
            'Project Updated',
            'The project "' . $record->name . '" has been updated by ' . auth()->user()->name,
            $record,
            auth()->user()
        );

        return $record;
    }

    protected function getSavedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Project Updated')
            ->body('The project has been updated successfully.');
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        // Load related data for editing
        if ($this->record->contractInfo) {
            $data['contractInfo'] = $this->record->contractInfo->toArray();
            
            // Load gallery files if they exist
            if ($this->record->contractInfo->gallery) {
                $data['contractInfo']['gallery'] = $this->record->contractInfo->gallery->pluck('file')->toArray();
            }
        }

        return $data;
    }
}