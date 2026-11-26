<?php

namespace App\Notifications;

use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells someone their ATHEER access has ended, by email and on the bell.
 * The first notice goes out on day 0, the final one on day 5; the projects
 * are deleted on day 7 unless access is renewed.
 */
class AtheerAccessEnding extends Notification
{
    public function __construct(
        public int $projectCount,
        public CarbonInterface $deleteOn,
        public bool $final = false,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = $this->deleteOn->translatedFormat('j F Y');

        $mail = (new MailMessage)
            ->subject($this->final
                ? __('Last warning: your ATHEER projects will be deleted')
                : __('Your ATHEER access has ended'))
            ->line($this->final
                ? __('Last warning: your ATHEER projects will be deleted on :date.', ['date' => $date])
                : __('Your ATHEER access has ended. Your projects are read-only and will be deleted on :date. Renew before then to keep them.', ['date' => $date]));

        if ($this->projectCount > 0) {
            $mail->line(trans_choice(
                '{1} You have one ATHEER project.|[2,*] You have :count ATHEER projects.',
                $this->projectCount,
                ['count' => $this->projectCount],
            ));
        }

        return $mail
            ->action(__('Open ATHEER'), route('atheer.index'))
            ->line(__('Renewing restores everything, including sharing and exports.'));
    }

    /** The same shape as HubNotice, so the bell shows it like any other notice. */
    public function toArray(object $notifiable): array
    {
        $text = $this->final
            ? 'Last warning: your ATHEER projects will be deleted on :date.'
            : 'Your ATHEER access has ended. Your projects are read-only and will be deleted on :date. Renew before then to keep them.';

        return (new HubNotice(
            'atheer',
            $text,
            ['date' => $this->deleteOn->translatedFormat('j F Y')],
            route('atheer.index'),
        ))->toArray($notifiable);
    }
}
