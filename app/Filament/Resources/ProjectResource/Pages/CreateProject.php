<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Models\Project;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\ProjectResource;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;
use App\Services\NotificationService;

class CreateProject extends CreateRecord
{
    protected static string $resource = ProjectResource::class;

    protected function getFormSchema(): array
    {
        return ProjectResource::getWizardFormSchema();
    }

    protected function handleRecordCreation(array $data): Project
    {
        // Extract nested data
        $addresses = $data['addresses'] ?? [];
        $contractInfo = $data['contractInfo'] ?? [];
        $contractGallery = $contractInfo['gallery'] ?? [];

        // Clean up the main data array
        unset($data['addresses'], $data['contractInfo']);
        unset($contractInfo['gallery']);
        $data['user_id'] = auth()->user()->id;
        // Create the project
        $project = Project::create($data);

        // Create addresses if any
        if (!empty($addresses)) {
            $project->addresses()->createMany($addresses);
        }

        // Create contract info if provided
        if (!empty($contractInfo)) {
            $contract = $project->contractInfo()->create($contractInfo);
            
            // Create gallery items if any
            if (!empty($contractGallery)) {
                foreach ($contractGallery as $file) {
                    $contract->gallery()->create(['file' => $file]);
                }
            }
        }

        // Send project creation notification
        NotificationService::sendProjectNotification(
            'project_created',
            'New Project Created',
            'A new project "' . $project->name . '" has been created by ' . auth()->user()->name,
            $project,
            auth()->user()
        );

        return $project;
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Project Created')
            ->body('The project has been created successfully with all related information.');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->user()->id;
        return $data;
    }
}