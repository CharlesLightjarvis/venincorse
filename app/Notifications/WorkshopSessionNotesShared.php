<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\WorkshopEnrollment;
use App\Models\WorkshopSession;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The teacher shared (or updated) the summary and homework of a workshop session. */
final class WorkshopSessionNotesShared extends Notification implements ShouldQueue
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
        $enrollment = WorkshopEnrollment::query()
            ->where('user_id', $notifiable->id)
            ->where('workshop_cohort_id', $session->workshop_cohort_id)
            ->latest()
            ->first();

        $message = (new MailMessage)
            ->subject(($session->homework ? 'Tes devoirs' : 'Le résumé').' de la séance '.$session->position.' — atelier '.$session->cohort->title())
            ->greeting('Bonjour '.$this->plain($notifiable->name).',')
            ->line('Ton professeur a partagé le résumé de la séance '.$session->position.' du '.$this->courseSessionDate($session->starts_at, $notifiable).'.');

        foreach (['Ce qui a été vu' => $session->summary, 'Devoirs' => $session->homework] as $title => $text) {
            if ($text === null) {
                continue;
            }
            $message->line('**'.$title.' :**');
            foreach (preg_split('/\R+/', $text) ?: [] as $paragraph) {
                $message->line($this->plain($paragraph));
            }
        }

        return $message
            ->action('Voir mes devoirs', $enrollment ? route('workshop-enrollments.show', $enrollment) : route('workshop-enrollments.index'))
            ->salutation($this->signature());
    }
}
