<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CreateWorkshopEnrollmentCancellation;
use App\Http\Requests\CreateWorkshopEnrollmentCancellationRequest;
use App\Models\WorkshopEnrollment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final readonly class WorkshopEnrollmentCancellationController
{
    public function store(CreateWorkshopEnrollmentCancellationRequest $request, WorkshopEnrollment $enrollment, CreateWorkshopEnrollmentCancellation $cancel): RedirectResponse
    {
        $cancel->handle($enrollment, $request->integer('refund_cents'), $request->string('reason')->trim()->toString());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('workshops.enrollment_cancelled', [], 'fr')]);

        return back();
    }
}
