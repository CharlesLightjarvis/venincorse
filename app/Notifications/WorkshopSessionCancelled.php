<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\WorkshopSession;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The teacher cancelled one session of the student's workshop. */
final class WorkshopSessionCancelled extends Notification implements ShouldQueue
{
    use DescribesTrialSession, Queueable;

    public function __construct(public WorkshopSession $session)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $session = $this->session->loadMissing('cohort');

        return (new MailMessage)
            ->subject('La séance '.$session->position.' est annulée — atelier '.$session->cohort->title())
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line('La séance '.$session->position.' de ton atelier '.$session->cohort->title().' est annulée.')
            ->line('**Séance prévue :** '.$this->courseSessionDate($session->starts_at, $notifiable))
            ->line('**Motif :** '.$this->plain($session->cancellation_reason))
            ->line('Ton professeur te communiquera une nouvelle date si la séance est reportée.')
            ->action('Voir mes ateliers', route('workshop-enrollments.index'))
            ->salutation($this->signature());
    }
}
