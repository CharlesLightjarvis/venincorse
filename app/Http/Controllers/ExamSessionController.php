<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RecordExamSessionAttendance;
use App\Actions\UpdateExamSession;
use App\Actions\UpdateExamSessionNotes;
use App\Http\Requests\UpdateExamSessionAttendanceRequest;
use App\Http\Requests\UpdateExamSessionNotesRequest;
use App\Http\Requests\UpdateExamSessionRequest;
use App\Models\ExamSession;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final readonly class ExamSessionController
{
    /** The teacher changes one session: its own visio link, its date and hour, or cancels it. */
    public function update(UpdateExamSessionRequest $request, ExamSession $session, UpdateExamSession $updateSession): RedirectResponse
    {
        $updateSession->handle($session, $request->changes());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.session_saved', [], 'fr')]);

        return back();
    }

    /** The teacher writes the summary and homework; students read them in their exam page and by email. */
    public function updateNotes(UpdateExamSessionNotesRequest $request, ExamSession $session, UpdateExamSessionNotes $updateNotes): RedirectResponse
    {
        $updateNotes->handle($session, $request->notes());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.session_notes_saved', [], 'fr')]);

        return back();
    }

    public function updateAttendance(UpdateExamSessionAttendanceRequest $request, ExamSession $session, RecordExamSessionAttendance $record): RedirectResponse
    {
        $record->handle($session, $request->attendances());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.attendance_saved', [], 'fr')]);

        return back();
    }
}
