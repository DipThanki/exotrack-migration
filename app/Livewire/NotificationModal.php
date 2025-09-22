<?php

namespace App\Livewire;

use Livewire\Component;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Pages\Concerns\InteractsWithRecord;
use Filament\Notifications\Notification;
use Filament\Forms\Components\TextInput;
use Livewire\Attributes\On;

class NotificationModal extends Component
{
    public bool $showModal = false;

    #[On('open-notification-modal')]
    public function open()
    {
        $this->showModal = true;
    }

    public function render()
    {
        return view('livewire.notification-modal');
    }
}


