<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateExamCohort;
use App\Enums\CourseEnrollmentStatus;
use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\ExamPace;
use App\Enums\ExamProvider;
use App\Enums\ExamScope;
use App\Http\Requests\StoreExamCohortRequest;
use App\Http\Requests\UpdateExamCohortRequest;
use App\Http\Resources\ExamCohortResource;
use App\Http\Resources\ExamEnrollmentResource;
use App\Models\ExamCohort;
use App\Services\ExamCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class ExamCohortController
{
    public function index(Request $request): Response
    {
        $cohorts = ExamCohort::query()
            ->withCount(['sessions', 'enrollments as taken_seats' => fn ($query) => $query->holdingSeat()])
            ->orderByRaw('ends_at < ? asc', [now()])
            ->orderBy('starts_at')
            ->get();

        return Inertia::render('exam-cohorts/index', [
            'cohorts' => ExamCohortResource::collection($cohorts)->resolve($request),
        ]);
    }

    public function create(ExamCatalog $catalog): Response
    {
        return Inertia::render('exam-cohorts/create', [
            'providers' => array_map(fn (ExamProvider $provider): array => ['value' => $provider->value, 'label' => $provider->label()], ExamProvider::cases()),
            'levels' => array_map(fn (CourseLevel $level): array => ['value' => $level->value, 'label' => strtoupper($level->value)], CourseLevel::cases()),
            'scopes' => array_map(fn (ExamScope $scope): array => ['value' => $scope->value, 'label' => $scope->label()], ExamScope::cases()),
            'formats' => array_map(fn (CourseFormat $format): array => ['value' => $format->value, 'label' => $format->label(), 'max_capacity' => $format->maxCapacity()], CourseFormat::cases()),
            'paces' => array_map(fn (ExamPace $pace): array => ['value' => $pace->value, 'label' => $pace->label(), 'weekdays' => $pace->weekdays()], ExamPace::cases()),
            'packages' => $catalog->packages(),
            'startHours' => config('exams.session_start_hours'),
            'sessionMinutes' => config('exams.session_minutes'),
            'timezone' => config('trials.timezone'),
        ]);
    }

    public function store(StoreExamCohortRequest $request, CreateExamCohort $createCohort): RedirectResponse
    {
        $cohort = $createCohort->handle($request->cohort());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.cohort_created', [], 'fr')]);

        return to_route('exam-cohorts.show', $cohort);
    }

    public function show(Request $request, ExamCohort $cohort): Response
    {
        $enrollments = $cohort->enrollments()->with(['user', 'cohort'])
            ->whereIn('status', [
                CourseEnrollmentStatus::Pending, CourseEnrollmentStatus::Processing, CourseEnrollmentStatus::Confirmed,
                CourseEnrollmentStatus::PaymentReview, CourseEnrollmentStatus::Refunded, CourseEnrollmentStatus::Cancelled,
            ])
            ->where(fn ($query) => $query->where('status', '!=', CourseEnrollmentStatus::Pending)->orWhere('expires_at', '>', now()))
            ->oldest()
            ->get();

        return Inertia::render('exam-cohorts/show', [
            'cohort' => ExamCohortResource::make($cohort->load('sessions.attendances')->loadCount('sessions'))->resolve($request),
            'enrollments' => ExamEnrollmentResource::collection($enrollments)->resolve($request),
            'paces' => array_map(fn (ExamPace $pace): array => ['value' => $pace->value, 'label' => $pace->label(), 'weekdays' => $pace->weekdays()], ExamPace::cases()),
            'startHours' => config('exams.session_start_hours'),
            'timezone' => config('trials.timezone'),
        ]);
    }

    public function update(UpdateExamCohortRequest $request, ExamCohort $cohort): RedirectResponse
    {
        $cohort->update($request->changes());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.cohort_saved', [], 'fr')]);

        return back();
    }

    /** Only a group nobody ever enrolled in is deleted; otherwise it is closed to new enrollments. */
    public function destroy(ExamCohort $cohort): RedirectResponse
    {
        if ($cohort->enrollments()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('exams.cohort_not_deletable', [], 'fr')]);

            return back();
        }
        $cohort->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.cohort_deleted', [], 'fr')]);

        return to_route('exam-cohorts.index');
    }
}
