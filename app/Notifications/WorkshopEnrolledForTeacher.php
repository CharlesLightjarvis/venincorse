<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\WorkshopEnrollment;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the people who manage the workshops that a student joined a group. */
final class WorkshopEnrolledForTeacher extends Notification implements ShouldQueue
{
    use DescribesTrialSession, Queueable;

    public function __construct(public WorkshopEnrollment $enrollment)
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
        $enrollment = $this->enrollment->loadMissing(['cohort', 'user']);
        $cohort = $enrollment->cohort;

        return (new MailMessage)
            ->subject('Nouvelle inscription atelier : '.$enrollment->user->name.' · '.$cohort->title())
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line($enrollment->payment_method?->isManual()
                ? $this->plain($enrollment->user->name).' a été inscrit par l’équipe ('.$enrollment->payment_method->label().') à l’atelier '.$cohort->title().' ('.$cohort->format->label().').'
                : $this->plain($enrollment->user->name).' s’est inscrit et a payé l’atelier '.$cohort->title().' ('.$cohort->format->label().').')
            ->line('**Objectif :** '.$this->plain($enrollment->goal))
            ->line('**Places restantes :** '.$cohort->seatsLeft().' sur '.$cohort->capacity)
            ->action('Voir le groupe', route('workshop-cohorts.show', $cohort))
            ->salutation($this->signature());
    }
}
