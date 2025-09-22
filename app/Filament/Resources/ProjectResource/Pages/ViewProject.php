<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use Filament\Resources\Pages\Page;
use App\Models\Project;
use App\Filament\Resources\ProjectResource;

class ViewProject extends Page
{
    public $record;

    protected static string $resource = ProjectResource::class;

    protected static string $view = 'vendor.filament.pages.view-project';

    public function mount(Project $record)
    {
        $this->record = $record;
    }
}