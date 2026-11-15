<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateExamEnrollmentCancellation;
use App\Http\Requests\CreateExamEnrollmentCancellationRequest;
use App\Models\ExamEnrollment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final readonly class ExamEnrollmentCancellationController
{
    public function store(CreateExamEnrollmentCancellationRequest $request, ExamEnrollment $enrollment, CreateExamEnrollmentCancellation $cancel): RedirectResponse
    {
        $cancel->handle($enrollment, $request->integer('refund_cents'), $request->string('reason')->trim()->toString());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('exams.enrollment_cancelled', [], 'fr')]);

        return back();
    }
}
