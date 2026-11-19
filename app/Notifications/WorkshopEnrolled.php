<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Enums\CoursePaymentMethod;
use App\Models\WorkshopEnrollment;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the student once the payment is verified and the seat is theirs; it also confirms the contract terms. */
final class WorkshopEnrolled extends Notification implements ShouldQueue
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
        $enrollment = $this->enrollment->loadMissing('cohort');
        $cohort = $enrollment->cohort;
        $method = $enrollment->payment_method ?? CoursePaymentMethod::Stripe;
        $euros = number_format($enrollment->amount_cents / 100, 2, ',', ' ').' €';
        $date = fn ($value): string => $value->setTimezone($enrollment->timezone)->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH:mm').' ('.$enrollment->timezone.')';
        $sessions = $cohort->sessions()->count();

        return (new MailMessage)
            ->subject('Ton atelier '.$cohort->title().' est confirmé')
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line($method->isManual()
                ? 'Ton inscription est confirmée : ta place dans l’atelier est réservée.'
                : 'Ton paiement est vérifié : ta place dans l’atelier est réservée.')
            ->line('**Atelier :** '.$cohort->title().', '.$cohort->format->label().', '.$sessions.' séance'.($sessions > 1 ? 's' : ''))
            ->line('**Première séance :** '.$date($cohort->starts_at))
            ->line('**Dernière séance :** '.$date($cohort->ends_at))
            ->line(match ($method) {
                CoursePaymentMethod::Offer => '**Montant :** place offerte par l’école.',
                CoursePaymentMethod::BankTransfer => '**Montant payé :** '.$euros.' (virement reçu).',
                CoursePaymentMethod::Transfer => '**Montant payé :** '.$euros.' (transfert d’une inscription précédente).',
                CoursePaymentMethod::Stripe => '**Montant payé :** '.$euros,
            })
            ->line('Les séances, le support et le lien de la visio t’attendent dans ton espace.')
            ->line('**Droit de rétractation :** tu peux te rétracter sans justification jusqu’au '
                .$enrollment->withdrawalEndsAt()->setTimezone($enrollment->timezone)->locale('fr')->isoFormat('D MMMM YYYY')
                .', en nous écrivant. Si l’atelier a déjà commencé à ta demande, seule la part non suivie est remboursée.')
            ->action('Voir mon atelier', route('workshop-enrollments.show', $enrollment))
            ->salutation($this->signature());
    }
}
