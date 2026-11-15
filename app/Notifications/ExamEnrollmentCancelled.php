<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\ExamEnrollment;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the student their exam enrollment ended, why, and what was refunded. */
final class ExamEnrollmentCancelled extends Notification implements ShouldQueue
{
    use DescribesTrialSession, Queueable;

    public function __construct(public ExamEnrollment $enrollment, public int $refundCents)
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
            ->subject('Ton inscription à la prépa '.$cohort->provider->label().' '.strtoupper($cohort->level->value).' est annulée')
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line('Ton inscription à la préparation '.$cohort->title().' est annulée.')
            ->line('**Motif :** '.$this->plain($this->enrollment->cancellation_reason))
            ->line(match (true) {
                $this->refundCents === 0 => 'Aucun remboursement n’est prévu.',
                $this->enrollment->payment_method?->isManual() === true => '**Remboursement :** '.number_format($this->refundCents / 100, 2, ',', ' ').' €. L’école te contactera pour les modalités du remboursement.',
                default => '**Remboursement :** '.number_format($this->refundCents / 100, 2, ',', ' ').' €, sur le moyen de paiement utilisé, sous quelques jours selon ta banque.',
            })
            ->action('Voir mes examens', route('exam-enrollments.index'))
            ->salutation($this->signature());
    }
}
