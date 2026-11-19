<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CourseEnrollmentStatus;
use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;
use App\Models\WorkshopEnrollment;
use App\Models\WorkshopManual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** The private PDFs of the workshops, one per theme and level, shared by every group. */
final readonly class WorkshopManualController
{
    public function index(): Response
    {
        return Inertia::render('workshop-manuals/index', [
            'manuals' => WorkshopManual::query()->orderBy('theme')->orderBy('level')
                ->get(['id', 'theme', 'level', 'original_name', 'size']),
            'themes' => array_map(fn (WorkshopTheme $theme): array => ['value' => $theme->value, 'label' => $theme->label()], WorkshopTheme::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'theme' => ['required', Rule::enum(WorkshopTheme::class)],
            'level' => ['required', Rule::enum(CourseLevel::class)],
            'file' => ['required', 'file', 'mimes:pdf', 'max:102400'],
        ]);

        $file = $request->file('file');
        $path = $file->store('workshop-manuals', 'local');
        abort_if($path === false, 500, 'Impossible de sauvegarder le fichier.');

        try {
            $manual = WorkshopManual::query()->firstOrNew(['theme' => $data['theme'], 'level' => $data['level']]);
            $oldPath = $manual->exists ? $manual->path : null;
            $manual->fill(['path' => $path, 'original_name' => $file->getClientOriginalName(), 'size' => $file->getSize()]);
            $manual->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
        if ($oldPath !== null && $oldPath !== $path) {
            Storage::disk('local')->delete($oldPath);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Le support a été enregistré.']);

        return back();
    }

    /** The PDF of the student's own confirmed workshop, for its theme and level only. */
    public function show(Request $request, WorkshopEnrollment $enrollment, WorkshopManual $manual): StreamedResponse
    {
        $cohort = $enrollment->cohort;
        abort_unless(
            $enrollment->user_id === $request->user()->id
            && $enrollment->status === CourseEnrollmentStatus::Confirmed
            && $cohort->cancelled_at === null
            && $manual->theme === $cohort->theme
            && $manual->level === $cohort->level
            && Storage::disk('local')->exists($manual->path),
            404,
        );

        return Storage::disk('local')->response($manual->path, 'support.pdf', [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'no-referrer',
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }
}
