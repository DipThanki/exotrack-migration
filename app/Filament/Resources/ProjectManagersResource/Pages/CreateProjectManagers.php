<?php

namespace App\Filament\Resources\ProjectManagersResource\Pages;

use App\Filament\Resources\ProjectManagersResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use App\Mail\WelcomeProjectManagerMail;
use Illuminate\Support\Str;
use App\Helpers\PasswordGenerator;

class CreateProjectManagers extends CreateRecord
{
    protected static string $resource = ProjectManagersResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Generate a strong password that meets validation requirements
        $randomPassword = PasswordGenerator::generate(12);
        $data['password'] = Hash::make($randomPassword);
        
        // Store password temporarily to send in email after creation
        $this->temporaryPassword = $randomPassword;

        return $data;
    }

    protected $temporaryPassword;

    protected function afterCreate(): void
    {
        // Send welcome email with the random password
        try {
            Mail::to($this->record->email)->send(new WelcomeProjectManagerMail($this->record, $this->temporaryPassword));
        } catch (\Exception $e) {
            // Handle email sending failure silently or log it
            \Log::error('Failed to send welcome email: ' . $e->getMessage());
        }
        
        // Assign role if needed
        // $this->record->assignRole([$this->data['role']]);
        // $this->record->syncRoles([$this->data['role']]);
    }
}
