<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\WorkshopSession;
use App\Notifications\Concerns\DescribesTrialSession;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** One session of the student's workshop moved to another date or hour. */
final class WorkshopSessionRescheduled extends Notification implements ShouldQueue
{
    use DescribesTrialSession, Queueable;

    public function __construct(public WorkshopSession $session, public CarbonImmutable $previousStartsAt)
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
            ->subject('Ta séance '.$session->position.' a été déplacée — atelier '.$session->cohort->title())
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line('La séance '.$session->position.' de ton atelier '.$session->cohort->title().' a été déplacée par ton professeur.')
            ->line('**Ancienne date :** '.$this->courseSessionDate($this->previousStartsAt, $notifiable))
            ->line('**Nouvelle date :** '.$this->courseSessionDate($session->starts_at, $notifiable))
            ->action('Voir mon planning', route('workshop-enrollments.index'))
            ->salutation($this->signature());
    }
}
