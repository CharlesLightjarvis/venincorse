<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\RecordWorkshopSessionAttendance;
use App\Actions\UpdateWorkshopSession;
use App\Actions\UpdateWorkshopSessionNotes;
use App\Http\Requests\UpdateWorkshopSessionAttendanceRequest;
use App\Http\Requests\UpdateWorkshopSessionNotesRequest;
use App\Http\Requests\UpdateWorkshopSessionRequest;
use App\Models\WorkshopSession;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final readonly class WorkshopSessionController
{
    /** The teacher changes one session: its own visio link, its date and hour, or cancels it. */
    public function update(UpdateWorkshopSessionRequest $request, WorkshopSession $session, UpdateWorkshopSession $updateSession): RedirectResponse
    {
        $updateSession->handle($session, $request->changes());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.session_saved', [], 'fr')]);

        return back();
    }

    /** The teacher writes the summary and homework; students read them in their workshop page and by email. */
    public function updateNotes(UpdateWorkshopSessionNotesRequest $request, WorkshopSession $session, UpdateWorkshopSessionNotes $updateNotes): RedirectResponse
    {
        $updateNotes->handle($session, $request->notes());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.session_notes_saved', [], 'fr')]);

        return back();
    }

    public function updateAttendance(UpdateWorkshopSessionAttendanceRequest $request, WorkshopSession $session, RecordWorkshopSessionAttendance $record): RedirectResponse
    {
        $record->handle($session, $request->attendances());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('courses.attendance_saved', [], 'fr')]);

        return back();
    }
}
