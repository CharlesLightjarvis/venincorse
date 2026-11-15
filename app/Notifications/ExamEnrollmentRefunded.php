<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ExamEnrollment;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The payment arrived after the seat was released and the group was full or had started: it was refunded in full. */
final class ExamEnrollmentRefunded extends Notification implements ShouldQueue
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
        $cohort = $this->enrollment->loadMissing('cohort')->cohort;

        return (new MailMessage)
            ->subject('Ton paiement pour la prépa '.$cohort->provider->label().' '.strtoupper($cohort->level->value).' a été remboursé')
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line('Ton paiement est arrivé après la fin de la réservation de ta place, et le groupe n’en avait plus de libre.')
            ->line('Nous t’avons remboursé intégralement, sur le moyen de paiement utilisé, sous quelques jours selon ta banque.')
            ->action('Choisir un autre groupe', route('exam-enrollments.create', [
                'provider' => $cohort->provider->value,
                'level' => $cohort->level->value,
            ]))
            ->salutation($this->signature());
    }
}
