<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateManualExamEnrollment;
use App\Enums\CoursePaymentMethod;
use App\Enums\PermissionEnum;
use App\Http\Requests\StoreManualExamEnrollmentRequest;
use App\Models\ExamCohort;
use App\Models\User;
use App\Notifications\ExamEnrolled;
use App\Notifications\ExamEnrolledForTeacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

final readonly class ManualExamEnrollmentController
{
    public function store(StoreManualExamEnrollmentRequest $request, CreateManualExamEnrollment $createEnrollment): RedirectResponse
    {
        $student = User::query()->where('email', $request->string('email')->trim()->lower()->toString())->firstOrFail();
        $reference = trim((string) $request->input('payment_reference'));

        $enrollment = $createEnrollment->handle(
            $student,
            ExamCohort::query()->findOrFail($request->integer('cohort_id')),
            CoursePaymentMethod::from($request->string('payment_method')->toString()),
            $reference !== '' ? $reference : null,
            (string) $request->input('goal', ''),
        );
        $enrollment->load(['cohort', 'user']);
        $student->notify(new ExamEnrolled($enrollment));
        Notification::send(User::permission(PermissionEnum::ManageExams->value)->get(), new ExamEnrolledForTeacher($enrollment));
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.manual_enrollment_created', [], 'fr')]);

        return back();
    }
}
