<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateWorkshopCheckout;
use App\Actions\CreateWorkshopEnrollment;
use App\Actions\ReconcileWorkshopEnrollmentPayment;
use App\Enums\CourseEnrollmentStatus;
use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;
use App\Http\Requests\StoreWorkshopEnrollmentRequest;
use App\Http\Resources\WorkshopCohortResource;
use App\Http\Resources\WorkshopEnrollmentResource;
use App\Models\WorkshopCohort;
use App\Models\WorkshopEnrollment;
use App\Models\WorkshopManual;
use App\Services\WorkshopCatalog;
use App\Services\WorkshopPaymentGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final readonly class WorkshopEnrollmentController
{
    /** The public enrollment page: the open workshop groups, the student picks one and pays. */
    public function create(Request $request, WorkshopPaymentGateway $gateway, WorkshopCatalog $catalog): Response
    {
        $cohorts = WorkshopCohort::query()
            ->with('sessions')
            ->withCount(['enrollments as taken_seats' => fn ($query) => $query->holdingSeat()])
            ->where('is_published', true)
            ->whereNull('cancelled_at')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get();
        $enrolledCohortIds = $request->user()
            ? WorkshopEnrollment::query()->where('user_id', $request->user()->id)
                ->whereIn('status', CourseEnrollmentStatus::seatHoldingCases())
                ->pluck('workshop_cohort_id')
            : collect();

        return Inertia::render('workshop-enrollments/create', [
            'cohorts' => WorkshopCohortResource::collection($cohorts)->resolve($request),
            'packages' => $catalog->packages(),
            'themes' => array_map(fn (WorkshopTheme $theme): array => ['value' => $theme->value, 'label' => $theme->label()], WorkshopTheme::cases()),
            'selected' => [
                'theme' => WorkshopTheme::tryFrom((string) $request->query('theme'))?->value ?? WorkshopTheme::Grammar->value,
                'level' => CourseLevel::tryFrom((string) $request->query('level'))?->value ?? CourseLevel::B1->value,
                'format' => CourseFormat::tryFrom((string) $request->query('format'))?->value ?? CourseFormat::Group->value,
                'cohort' => $request->integer('cohort') ?: null,
            ],
            'enrolledCohortIds' => $enrolledCohortIds->values(),
            'paymentReady' => $gateway->ready(),
            'withdrawalDays' => config('workshops.withdrawal_days'),
            'holdMinutes' => config('workshops.hold_minutes'),
        ]);
    }

    public function store(StoreWorkshopEnrollmentRequest $request, CreateWorkshopEnrollment $createEnrollment, CreateWorkshopCheckout $createCheckout): HttpResponse
    {
        $enrollment = $createEnrollment->handle($request->user(), $request->cohort(), $request->enrollment());

        return Inertia::location($createCheckout->handle($enrollment));
    }

    /** Reopens the Stripe page of the student's own unpaid enrollment. */
    public function checkout(Request $request, WorkshopEnrollment $enrollment, CreateWorkshopCheckout $createCheckout): HttpResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);

        return Inertia::location($createCheckout->handle($enrollment));
    }

    /** The student's workshops; payments left unfinished at Stripe are checked first (`?refresh=1` on return). */
    public function index(Request $request, ReconcileWorkshopEnrollmentPayment $reconcile): Response
    {
        WorkshopEnrollment::query()->where('user_id', $request->user()->id)
            ->whereIn('status', [CourseEnrollmentStatus::Pending, CourseEnrollmentStatus::Processing])
            ->whereNotNull('stripe_session_id')
            ->latest()->limit(3)->get()
            ->each(fn (WorkshopEnrollment $enrollment) => $reconcile->handle($enrollment, force: $request->boolean('refresh')));

        $enrollments = WorkshopEnrollment::query()->with(['cohort.sessions', 'user'])
            ->where('user_id', $request->user()->id)
            ->whereNot(fn ($query) => $query->where('status', CourseEnrollmentStatus::Expired)->whereNull('paid_at'))
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('workshop-enrollments/index', [
            'enrollments' => WorkshopEnrollmentResource::collection($enrollments)->resolve($request),
        ]);
    }

    /** The student's own workshop: sessions with their summary and homework, support, payment and visio link. */
    public function show(Request $request, WorkshopEnrollment $enrollment): Response
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);

        $cohort = $enrollment->cohort;

        return Inertia::render('workshop-enrollments/show', [
            'enrollment' => WorkshopEnrollmentResource::make($enrollment->loadMissing(['cohort.sessions', 'user', 'attendances']))->resolve($request),
            'manual' => $enrollment->status === CourseEnrollmentStatus::Confirmed && $cohort->cancelled_at === null
                ? WorkshopManual::query()->where('theme', $cohort->theme->value)->where('level', $cohort->level->value)->first(['id', 'original_name', 'size', 'updated_at'])
                : null,
        ]);
    }
}
