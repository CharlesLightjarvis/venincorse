<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ExamEnrollment;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the people who manage the exam preparations that a student joined a group. */
final class ExamEnrolledForTeacher extends Notification implements ShouldQueue
{
    use DescribesTrialSession, Queueable;

    public function __construct(public ExamEnrollment $enrollment)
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

        $message = (new MailMessage)
            ->subject('Nouvelle inscription prépa : '.$enrollment->user->name.' · '.$cohort->provider->label().' '.strtoupper($cohort->level->value))
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line($enrollment->payment_method?->isManual()
                ? $this->plain($enrollment->user->name).' a été inscrit par l’équipe ('.$enrollment->payment_method->label().') à la préparation '.$cohort->title().' ('.$cohort->format->label().').'
                : $this->plain($enrollment->user->name).' s’est inscrit et a payé la préparation '.$cohort->title().' ('.$cohort->format->label().').')
            ->line('**Objectif :** '.$this->plain($enrollment->goal));
        if ($enrollment->exam_date) {
            $message->line('**Date d’examen visée :** '.$enrollment->exam_date->locale('fr')->isoFormat('D MMMM YYYY'));
        }

        return $message
            ->line('**Places restantes :** '.$cohort->seatsLeft().' sur '.$cohort->capacity)
            ->action('Voir le groupe', route('exam-cohorts.show', $cohort))
            ->salutation($this->signature());
    }
}
