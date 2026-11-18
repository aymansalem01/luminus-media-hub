<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * An in-app notice (the bell). It stores the English wording as a key plus
 * its details, so it is shown in whatever language the person uses when
 * they read it, and a link (a path on this site only) to open.
 */
class HubNotice extends Notification
{
    /**
     * @param  string  $kind  grade, assignment, announcement, reply, atheer
     * @param  string  $text  an English key from lang/ar.json, e.g. "New assignment in :course: :title"
     * @param  array<string, string>  $params
     */
    public function __construct(public string $kind, public string $text, public array $params, public string $url) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        // Keep only the path, so opening a notice can never send someone to another site.
        $path = parse_url($this->url, PHP_URL_PATH) ?: '/';
        $query = parse_url($this->url, PHP_URL_QUERY);

        return ['kind' => $this->kind, 'text' => $this->text, 'params' => $this->params, 'path' => $path.($query ? '?'.$query : '')];
    }
}
