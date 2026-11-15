<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ExamEnrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The printable receipt of an exam preparation paid by the student, shown inside their exam page. */
final readonly class ExamReceiptController
{
    public function show(Request $request, ExamEnrollment $enrollment): Response
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->hasReceipt(), 404);
        $enrollment->loadMissing(['cohort', 'user']);

        return response()->view('exam-receipt', [
            'enrollment' => $enrollment,
            'cohort' => $enrollment->cohort,
            'number' => 'RE-'.mb_strtoupper(mb_substr(str_replace('-', '', $enrollment->id), 0, 8)),
        ])->withHeaders([
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'",
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
