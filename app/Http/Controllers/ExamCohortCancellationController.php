<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelExamCohort;
use App\Http\Requests\CancelExamCohortRequest;
use App\Models\ExamCohort;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final readonly class ExamCohortCancellationController
{
    public function store(CancelExamCohortRequest $request, ExamCohort $cohort, CancelExamCohort $cancelCohort): RedirectResponse
    {
        $result = $cancelCohort->handle($cohort, $request->string('reason')->trim()->toString());

        Inertia::flash('toast', $result['failed'] !== []
            ? ['type' => 'error', 'message' => __('courses.cohort_cancelled_with_failures', ['cancelled' => $result['cancelled'], 'failed' => count($result['failed'])], 'fr')]
            : ['type' => 'success', 'message' => __('courses.cohort_cancelled', ['cancelled' => $result['cancelled'], 'released' => $result['released']], 'fr')]);

        return back();
    }
}
