<?php

namespace App\Filament\Resources\ContractResource\Pages;

use App\Models\Contract;
use Filament\Resources\Pages\CreateRecord;
use App\Filament\Resources\ContractResource;
use Illuminate\Database\Eloquent\Model;
use Filament\Notifications\Notification;

class CreateContract extends CreateRecord
{
    protected static string $resource = ContractResource::class;

    protected function getFormSchema(): array
    {
        return ContractResource::getWizardFormSchema();
    }

    protected function handleRecordCreation(array $data): Contract
    {
        // Extract nested data
        $addresses = $data['addresses'] ?? [];
        $contractInfo = $data['contractInfo'] ?? [];
        $contractGallery = $contractInfo['gallery'] ?? [];

        // Clean up the main data array
        unset($data['addresses'], $data['contractInfo']);
        unset($contractInfo['gallery']);
        $data['user_id'] = auth()->user()->id;
        // Create the contract
        $contract = Contract::create($data);

        // Create addresses if any
        if (!empty($addresses)) {
            $contract->addresses()->createMany($addresses);
        }

        // Create contract info if provided
        if (!empty($contractInfo)) {
            $contract = $contract->contractInfo()->create($contractInfo);
            
            // Create gallery items if any
            if (!empty($contractGallery)) {
                foreach ($contractGallery as $file) {
                    $contract->gallery()->create(['file' => $file]);
                }
            }
        }

        return $contract;
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('Contract Created Successfully')
            ->body('The contract has been created successfully with all related information.');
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