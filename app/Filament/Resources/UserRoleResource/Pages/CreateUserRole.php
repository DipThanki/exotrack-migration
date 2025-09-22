<?php

namespace App\Filament\Resources\UserRoleResource\Pages;

use App\Filament\Resources\UserRoleResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateUserRole extends CreateRecord
{
    protected static string $resource = UserRoleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['password'] = Hash::make('Test@123');
        return $data;
    }

    protected function afterCreate(): void
    {
        // Assign role
        $this->record->assignRole([$this->data['role']]);
        // $this->record->syncRoles([$this->data['role']]);
    }
}
