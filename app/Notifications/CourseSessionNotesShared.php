<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\CourseEnrollment;
use App\Models\CourseSession;
use App\Notifications\Concerns\DescribesTrialSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The teacher shared (or updated) the summary and homework of a session. */
final class CourseSessionNotesShared extends Notification implements ShouldQueue
{
    use DescribesTrialSession, Queueable;

    public function __construct(public CourseSession $session)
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
        $enrollment = CourseEnrollment::query()
            ->where('user_id', $notifiable->id)
            ->where('course_cohort_id', $session->course_cohort_id)
            ->latest()
            ->first();

        $message = (new MailMessage)
            ->subject(($session->homework ? 'Tes devoirs' : 'Le résumé').' de la séance '.$session->position.' — parcours '.strtoupper($session->cohort->level->value))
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
            ->action('Voir mes devoirs', $enrollment ? route('course-enrollments.show', $enrollment) : route('course-enrollments.index'))
            ->salutation($this->signature());
    }
}
