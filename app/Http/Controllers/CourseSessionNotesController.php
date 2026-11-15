<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\UpdateCourseSessionNotes;
use App\Http\Requests\UpdateCourseSessionNotesRequest;
use App\Models\CourseSession;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final readonly class CourseSessionNotesController
{
    /** The teacher writes what the session covered and the homework; students read it in their course and by email. */
    public function update(UpdateCourseSessionNotesRequest $request, CourseSession $session, UpdateCourseSessionNotes $updateNotes): RedirectResponse
    {
        $updateNotes->handle($session, $request->notes());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.session_notes_saved', [], 'fr')]);

        return back();
    }
}
