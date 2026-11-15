<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CourseEnrollmentStatus;
use App\Enums\CourseLevel;
use App\Enums\ExamProvider;
use App\Models\ExamEnrollment;
use App\Models\ExamManual;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** The private PDFs of the exam preparations, one per certificate, level and kind, shared by every group. */
final readonly class ExamManualController
{
    public function index(): Response
    {
        return Inertia::render('exam-manuals/index', [
            'manuals' => ExamManual::query()->orderBy('provider')->orderBy('level')->orderBy('type')
                ->get(['id', 'provider', 'level', 'type', 'original_name', 'size']),
            'providers' => array_map(fn (ExamProvider $provider): array => ['value' => $provider->value, 'label' => $provider->label()], ExamProvider::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'provider' => ['required', Rule::enum(ExamProvider::class)],
            'level' => ['required', Rule::enum(CourseLevel::class)],
            'type' => ['required', Rule::in(ExamManual::TYPES)],
            'file' => ['required', 'file', 'mimes:pdf', 'max:102400'],
        ]);

        $file = $request->file('file');
        $path = $file->store('exam-manuals', 'local');
        abort_if($path === false, 500, 'Impossible de sauvegarder le fichier.');

        try {
            $manual = ExamManual::query()->firstOrNew(['provider' => $data['provider'], 'level' => $data['level'], 'type' => $data['type']]);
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

    /** The PDF of the student's own confirmed preparation, for its certificate and level only. */
    public function show(Request $request, ExamEnrollment $enrollment, ExamManual $manual): StreamedResponse
    {
        $cohort = $enrollment->cohort;
        abort_unless(
            $enrollment->user_id === $request->user()->id
            && $enrollment->status === CourseEnrollmentStatus::Confirmed
            && $cohort->cancelled_at === null
            && $manual->provider === $cohort->provider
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
