<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when an admin creates an account: a link for the person to choose
 * their own password, so nobody else ever sees or sends it.
 */
class SetPasswordNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        $hours = (int) round(config('auth.passwords.users.expire', 1440) / 60);

        return (new MailMessage)
            ->subject(__('Your :app account is ready', ['app' => config('app.name')]))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__('An account has been created for you. Choose your password to sign in.'))
            ->action(__('Set my password'), $url)
            ->line(__('This link expires in :hours hours. If it expires, ask your administrator to send a new one.', ['hours' => $hours]));
    }
}
