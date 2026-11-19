<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CancelWorkshopCohort;
use App\Http\Requests\CancelWorkshopCohortRequest;
use App\Models\WorkshopCohort;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final readonly class WorkshopCohortCancellationController
{
    public function store(CancelWorkshopCohortRequest $request, WorkshopCohort $cohort, CancelWorkshopCohort $cancelCohort): RedirectResponse
    {
        $result = $cancelCohort->handle($cohort, $request->string('reason')->trim()->toString());

        Inertia::flash('toast', $result['failed'] !== []
            ? ['type' => 'error', 'message' => __('courses.cohort_cancelled_with_failures', ['cancelled' => $result['cancelled'], 'failed' => count($result['failed'])], 'fr')]
            : ['type' => 'success', 'message' => __('courses.cohort_cancelled', ['cancelled' => $result['cancelled'], 'released' => $result['released']], 'fr')]);

        return back();
    }
}
