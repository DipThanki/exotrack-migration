<?php

namespace App\Filament\Resources\ContractResource\Pages;

use Filament\Resources\Pages\Page;
use App\Models\Contract;
use App\Filament\Resources\ContractResource;

class ViewContract extends Page
{
    public $record;

    protected static string $resource = ContractResource::class;

    protected static string $view = 'vendor.filament.pages.view-contract';

    public function mount(Contract $record)
    {
        // Load all necessary relationships
        $this->record = $record->load([
            'project.address',
            'project.all_files',
            'all_files',
            'addresses',
            'requestsData'
        ]);
    }
}