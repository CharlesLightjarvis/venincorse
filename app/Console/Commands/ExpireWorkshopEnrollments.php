<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\ReconcileWorkshopEnrollmentPayment;
use App\Enums\CourseEnrollmentStatus;
use App\Models\WorkshopEnrollment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class ExpireWorkshopEnrollments extends Command
{
    protected $signature = 'workshops:expire-enrollments';

    protected $description = 'Release the seats of unpaid workshop enrollments and reconcile unfinished payments with Stripe, even when a webhook was missed';

    public function handle(ReconcileWorkshopEnrollmentPayment $reconcile): int
    {
        WorkshopEnrollment::query()
            ->whereIn('status', [CourseEnrollmentStatus::Pending, CourseEnrollmentStatus::Processing])
            ->where(fn ($query) => $query
                ->where('expires_at', '<', now())
                ->orWhere('checkout_started_at', '<', now()->subMinutes(5)))
            ->lazyById()
            ->each(function (WorkshopEnrollment $enrollment) use ($reconcile): void {
                if ($enrollment->stripe_session_id) {
                    // Delayed bank payments can stay "processing" for days: ask Stripe every 15 minutes, not every minute.
                    if ($enrollment->status === CourseEnrollmentStatus::Processing
                        && ! Cache::add('workshop-processing-check:'.$enrollment->id, true, now()->addMinutes(15))) {
                        return;
                    }
                    $reconcile->handle($enrollment, force: true);

                    return;
                }
                if ($enrollment->expires_at->isPast()) {
                    WorkshopEnrollment::query()->whereKey($enrollment->id)
                        ->whereNull('stripe_session_id')
                        ->where('status', CourseEnrollmentStatus::Pending)
                        ->update(['status' => CourseEnrollmentStatus::Expired]);
                }
            });

        return self::SUCCESS;
    }
}
