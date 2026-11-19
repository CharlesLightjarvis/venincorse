<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateManualWorkshopEnrollment;
use App\Enums\CoursePaymentMethod;
use App\Enums\PermissionEnum;
use App\Http\Requests\StoreManualWorkshopEnrollmentRequest;
use App\Models\User;
use App\Models\WorkshopCohort;
use App\Notifications\WorkshopEnrolled;
use App\Notifications\WorkshopEnrolledForTeacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

final readonly class ManualWorkshopEnrollmentController
{
    public function store(StoreManualWorkshopEnrollmentRequest $request, CreateManualWorkshopEnrollment $createEnrollment): RedirectResponse
    {
        $student = User::query()->where('email', $request->string('email')->trim()->lower()->toString())->firstOrFail();
        $reference = trim((string) $request->input('payment_reference'));

        $enrollment = $createEnrollment->handle(
            $student,
            WorkshopCohort::query()->findOrFail($request->integer('cohort_id')),
            CoursePaymentMethod::from($request->string('payment_method')->toString()),
            $reference !== '' ? $reference : null,
            (string) $request->input('goal', ''),
        );
        $enrollment->load(['cohort', 'user']);
        $student->notify(new WorkshopEnrolled($enrollment));
        Notification::send(User::permission(PermissionEnum::ManageWorkshops->value)->get(), new WorkshopEnrolledForTeacher($enrollment));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.manual_enrollment_created', [], 'fr')]);

        return back();
    }
}
