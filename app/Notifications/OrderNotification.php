<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;

class OrderNotification extends Notification
{
    use Queueable;

    public $order;
    public $message;
    public $url;

    /**
     * Create a new notification instance.
     */
    public function __construct($order = null, $message = 'New order received', $url = null)
    {
        $this->order = $order;
        $this->message = $message;
        $this->url = $url;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title('New order')
            ->icon('heroicon-o-shopping-bag')
            ->body($this->message)
            ->actions([
                Action::make('view')
                    ->button()
                    ->url($this->url ?? '/admin')
                    ->close(),
            ])
            ->getDatabaseMessage();
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New order',
            'body' => $this->message,
            'icon' => 'heroicon-o-shopping-bag',
            'url' => $this->url ?? '/admin',
        ];
    }
}
