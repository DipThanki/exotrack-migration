<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Project;
use App\Models\User;

class ProjectCreatedNotification extends Notification
{
    use Queueable;

    protected $project;
    protected $creator;

    /**
     * Create a new notification instance.
     */
    public function __construct(Project $project, User $creator)
    {
        $this->project = $project;
        $this->creator = $creator;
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
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->line('A new project has been created.')
                    ->line('Project: ' . $this->project->name)
                    ->line('Created by: ' . $this->creator->name)
                    ->action('View Project', url('/admin/projects/' . $this->project->id))
                    ->line('Thank you for using our application!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'New Project Created',
            'message' => 'A new project "' . $this->project->name . '" has been created by ' . $this->creator->name,
            'project_id' => $this->project->id,
            'project_name' => $this->project->name,
            'creator_id' => $this->creator->id,
            'creator_name' => $this->creator->name,
            'type' => 'project_created',
        ];
    }
}
