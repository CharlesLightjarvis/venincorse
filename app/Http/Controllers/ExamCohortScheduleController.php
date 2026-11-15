<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\UpdateExamCohortSchedule;
use App\Http\Requests\UpdateExamCohortScheduleRequest;
use App\Models\ExamCohort;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final readonly class ExamCohortScheduleController
{
    public function update(UpdateExamCohortScheduleRequest $request, ExamCohort $cohort, UpdateExamCohortSchedule $updateSchedule): RedirectResponse
    {
        $updateSchedule->handle($cohort, $request->schedule());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.schedule_saved', [], 'fr')]);

        return back();
    }
}
