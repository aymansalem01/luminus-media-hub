<?php

namespace App\Notifications;

use App\Models\Atheer\Project;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells someone an ATHEER project was shared with them: by email and on the bell. */
class AtheerProjectShared extends Notification
{
    public function __construct(public Project $project, public User $by, public string $role) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $role = $this->role === Project::ROLE_EDITOR ? __('Editor') : __('Viewer');

        return (new MailMessage)
            ->subject(__(':name shared an ATHEER project with you', ['name' => $this->by->name]))
            ->line(__(':name shared ":title" with you as :role.', ['name' => $this->by->name, 'title' => $this->project->title, 'role' => $role]))
            ->action(__('Open the project'), route('atheer.project', $this->project));
    }

    /** The same shape as HubNotice, so the bell shows it like any other notice. */
    public function toArray(object $notifiable): array
    {
        return (new HubNotice('atheer', ':name shared the ATHEER project ":title" with you.', ['name' => $this->by->name, 'title' => $this->project->title], route('atheer.project', $this->project)))->toArray($notifiable);
    }
}
