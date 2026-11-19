<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateExamCheckout;
use App\Actions\CreateExamEnrollment;
use App\Actions\ReconcileExamEnrollmentPayment;
use App\Enums\CourseEnrollmentStatus;
use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\ExamProvider;
use App\Enums\ExamScope;
use App\Http\Requests\StoreExamEnrollmentRequest;
use App\Http\Resources\ExamCohortResource;
use App\Http\Resources\ExamEnrollmentResource;
use App\Models\ExamCohort;
use App\Models\ExamEnrollment;
use App\Models\ExamManual;
use App\Services\ExamCatalog;
use App\Services\ExamPaymentGateway;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final readonly class ExamEnrollmentController
{
    /** The public enrollment page: the open preparation groups, the student picks one and pays. */
    public function create(Request $request, ExamPaymentGateway $gateway, ExamCatalog $catalog): Response
    {
        $cohorts = ExamCohort::query()
            ->with('sessions')
            ->withCount(['enrollments as taken_seats' => fn ($query) => $query->holdingSeat()])
            ->where('is_published', true)
            ->whereNull('cancelled_at')
            ->where('starts_at', '>', now())
            ->orderBy('starts_at')
            ->get();
        $enrolledCohortIds = $request->user()
            ? ExamEnrollment::query()->where('user_id', $request->user()->id)
                ->whereIn('status', CourseEnrollmentStatus::seatHoldingCases())
                ->pluck('exam_cohort_id')
            : collect();

        return Inertia::render('exam-enrollments/create', [
            'cohorts' => ExamCohortResource::collection($cohorts)->resolve($request),
            'packages' => $catalog->packages(),
            'providers' => array_map(fn (ExamProvider $provider): array => ['value' => $provider->value, 'label' => $provider->label()], ExamProvider::cases()),
            'scopes' => array_map(fn (ExamScope $scope): array => ['value' => $scope->value, 'label' => $scope->label()], ExamScope::cases()),
            'selected' => [
                'provider' => ExamProvider::tryFrom((string) $request->query('provider'))?->value ?? ExamProvider::Goethe->value,
                'level' => CourseLevel::tryFrom((string) $request->query('level'))?->value ?? CourseLevel::B1->value,
                'scope' => ExamScope::tryFrom((string) $request->query('scope'))?->value ?? ExamScope::Full->value,
                'format' => CourseFormat::tryFrom((string) $request->query('format'))?->value ?? CourseFormat::Group->value,
                'cohort' => $request->integer('cohort') ?: null,
            ],
            'enrolledCohortIds' => $enrolledCohortIds->values(),
            'paymentReady' => $gateway->ready(),
            'withdrawalDays' => config('exams.withdrawal_days'),
            'holdMinutes' => config('exams.hold_minutes'),
            'sessionMinutes' => config('exams.session_minutes'),
        ]);
    }

    public function store(StoreExamEnrollmentRequest $request, CreateExamEnrollment $createEnrollment, CreateExamCheckout $createCheckout): HttpResponse
    {
        $enrollment = $createEnrollment->handle($request->user(), $request->cohort(), $request->enrollment());

        return Inertia::location($createCheckout->handle($enrollment));
    }

    /** Reopens the Stripe page of the student's own unpaid enrollment. */
    public function checkout(Request $request, ExamEnrollment $enrollment, CreateExamCheckout $createCheckout): HttpResponse
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);

        return Inertia::location($createCheckout->handle($enrollment));
    }

    /** The student's exam preparations; payments left unfinished at Stripe are checked first (`?refresh=1` on return). */
    public function index(Request $request, ReconcileExamEnrollmentPayment $reconcile): Response
    {
        ExamEnrollment::query()->where('user_id', $request->user()->id)
            ->whereIn('status', [CourseEnrollmentStatus::Pending, CourseEnrollmentStatus::Processing])
            ->whereNotNull('stripe_session_id')
            ->latest()->limit(3)->get()
            ->each(fn (ExamEnrollment $enrollment) => $reconcile->handle($enrollment, force: $request->boolean('refresh')));

        $enrollments = ExamEnrollment::query()->with(['cohort.sessions', 'user'])
            ->where('user_id', $request->user()->id)
            ->whereNot(fn ($query) => $query->where('status', CourseEnrollmentStatus::Expired)->whereNull('paid_at'))
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('exam-enrollments/index', [
            'enrollments' => ExamEnrollmentResource::collection($enrollments)->resolve($request),
        ]);
    }

    /** The student's own preparation: sessions, mock exams, payment and visio link. */
    public function show(Request $request, ExamEnrollment $enrollment): Response
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);

        $cohort = $enrollment->cohort;

        return Inertia::render('exam-enrollments/show', [
            'enrollment' => ExamEnrollmentResource::make($enrollment->loadMissing(['cohort.sessions', 'user', 'attendances']))->resolve($request),
            'manuals' => $enrollment->status === CourseEnrollmentStatus::Confirmed && $cohort->cancelled_at === null
                ? ExamManual::query()->where('provider', $cohort->provider->value)->where('level', $cohort->level->value)
                    ->orderBy('type')->get(['id', 'type', 'original_name', 'size', 'updated_at'])
                : [],
        ]);
    }
}
