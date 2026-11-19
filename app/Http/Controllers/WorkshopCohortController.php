<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateWorkshopCohort;
use App\Enums\CourseEnrollmentStatus;
use App\Enums\CourseFormat;
use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;
use App\Http\Requests\StoreWorkshopCohortRequest;
use App\Http\Requests\UpdateWorkshopCohortRequest;
use App\Http\Resources\WorkshopCohortResource;
use App\Http\Resources\WorkshopEnrollmentResource;
use App\Models\WorkshopCohort;
use App\Services\WorkshopCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class WorkshopCohortController
{
    public function index(Request $request): Response
    {
        $cohorts = WorkshopCohort::query()
            ->withCount(['sessions', 'enrollments as taken_seats' => fn ($query) => $query->holdingSeat()])
            ->orderByRaw('ends_at < ? asc', [now()])
            ->orderBy('starts_at')
            ->get();

        return Inertia::render('workshop-cohorts/index', [
            'cohorts' => WorkshopCohortResource::collection($cohorts)->resolve($request),
        ]);
    }

    public function create(WorkshopCatalog $catalog): Response
    {
        return Inertia::render('workshop-cohorts/create', [
            'themes' => array_map(fn (WorkshopTheme $theme): array => ['value' => $theme->value, 'label' => $theme->label()], WorkshopTheme::cases()),
            'levels' => array_map(fn (CourseLevel $level): array => ['value' => $level->value, 'label' => strtoupper($level->value)], CourseLevel::cases()),
            'formats' => array_map(fn (CourseFormat $format): array => ['value' => $format->value, 'label' => $format->label(), 'max_capacity' => $format->maxCapacity()], CourseFormat::cases()),
            'packages' => $catalog->packages(),
            'maxSessions' => config('workshops.max_sessions'),
            'startHours' => config('workshops.session_start_hours'),
            'timezone' => config('trials.timezone'),
        ]);
    }

    public function store(StoreWorkshopCohortRequest $request, CreateWorkshopCohort $createCohort): RedirectResponse
    {
        $cohort = $createCohort->handle($request->cohort());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('workshops.cohort_created', [], 'fr')]);

        return to_route('workshop-cohorts.show', $cohort);
    }

    public function show(Request $request, WorkshopCohort $cohort): Response
    {
        $enrollments = $cohort->enrollments()->with(['user', 'cohort'])
            ->whereIn('status', [
                CourseEnrollmentStatus::Pending, CourseEnrollmentStatus::Processing, CourseEnrollmentStatus::Confirmed,
                CourseEnrollmentStatus::PaymentReview, CourseEnrollmentStatus::Refunded, CourseEnrollmentStatus::Cancelled,
            ])
            ->where(fn ($query) => $query->where('status', '!=', CourseEnrollmentStatus::Pending)->orWhere('expires_at', '>', now()))
            ->oldest()
            ->get();

        return Inertia::render('workshop-cohorts/show', [
            'cohort' => WorkshopCohortResource::make($cohort->load('sessions.attendances')->loadCount('sessions'))->resolve($request),
            'enrollments' => WorkshopEnrollmentResource::collection($enrollments)->resolve($request),
            'startHours' => config('workshops.session_start_hours'),
            'timezone' => config('trials.timezone'),
        ]);
    }

    public function update(UpdateWorkshopCohortRequest $request, WorkshopCohort $cohort): RedirectResponse
    {
        $cohort->update($request->changes());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('workshops.cohort_saved', [], 'fr')]);

        return back();
    }

    /** Only a group nobody ever enrolled in is deleted; otherwise it is closed to new enrollments. */
    public function destroy(WorkshopCohort $cohort): RedirectResponse
    {
        if ($cohort->enrollments()->exists()) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('workshops.cohort_not_deletable', [], 'fr')]);

            return back();
        }
        $cohort->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => __('workshops.cohort_deleted', [], 'fr')]);

        return to_route('workshop-cohorts.index');
    }
}
