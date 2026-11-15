<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\CoursePaymentMethod;
use App\Models\ExamEnrollment;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the student once the payment is verified and the seat is theirs; it also confirms the contract terms. */
final class ExamEnrolled extends Notification implements ShouldQueue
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
        $enrollment = $this->enrollment->loadMissing('cohort');
        $cohort = $enrollment->cohort;
        $method = $enrollment->payment_method ?? CoursePaymentMethod::Stripe;
        $euros = number_format($enrollment->amount_cents / 100, 2, ',', ' ').' €';
        $date = fn ($value): string => $value->setTimezone($enrollment->timezone)->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH:mm').' ('.$enrollment->timezone.')';

        return (new MailMessage)
            ->subject('Ta prépa '.$cohort->provider->label().' '.strtoupper($cohort->level->value).' est confirmée')
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line($method->isManual()
                ? 'Ton inscription est confirmée : ta place dans la préparation est réservée.'
                : 'Ton paiement est vérifié : ta place dans la préparation est réservée.')
            ->line('**Préparation :** '.$cohort->title().', '.$cohort->format->label().', rythme '.mb_strtolower($cohort->pace->label()))
            ->line('**Première séance :** '.$date($cohort->starts_at))
            ->line('**Dernière séance :** '.$date($cohort->ends_at))
            ->line(match ($method) {
                CoursePaymentMethod::Offer => '**Montant :** place offerte par l’école.',
                CoursePaymentMethod::BankTransfer => '**Montant payé :** '.$euros.' (virement reçu).',
                CoursePaymentMethod::Transfer => '**Montant payé :** '.$euros.' (transfert d’une inscription précédente).',
                CoursePaymentMethod::Stripe => '**Montant payé :** '.$euros,
            })
            ->line('Le planning, les examens blancs et le lien de la visio t’attendent dans ton espace. L’inscription officielle à l’examen et les frais du centre ne sont pas inclus.')
            ->line('**Droit de rétractation :** tu peux te rétracter sans justification jusqu’au '
                .$enrollment->withdrawalEndsAt()->setTimezone($enrollment->timezone)->locale('fr')->isoFormat('D MMMM YYYY')
                .', en nous écrivant. Si la préparation a déjà commencé à ta demande, seule la part non suivie est remboursée.')
            ->action('Voir ma prépa', route('exam-enrollments.show', $enrollment))
            ->salutation($this->signature());
    }
}
