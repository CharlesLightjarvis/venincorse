<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CourseEnrollment;
use App\Models\CourseInstallment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The printable receipt of what the student paid, shown inside the payment tab of their course. */
final readonly class CourseReceiptController
{
    public function show(Request $request, CourseEnrollment $enrollment): Response
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->hasReceipt(), 404);

        return $this->receipt($enrollment, [
            'number' => $this->number($enrollment, 1),
            'paid_at' => $enrollment->paid_at,
            'amount_cents' => $enrollment->amount_cents,
            'refunded_cents' => $enrollment->refunded_cents,
            'installment_label' => null,
        ]);
    }

    public function installment(Request $request, CourseEnrollment $enrollment, CourseInstallment $installment): Response
    {
        abort_unless($enrollment->user_id === $request->user()->id && $enrollment->installmentHasReceipt($installment), 404);
        $count = $enrollment->installments()->count();

        return $this->receipt($enrollment, [
            'number' => $this->number($enrollment, $installment->position),
            'paid_at' => $installment->paid_at,
            'amount_cents' => $installment->amount_cents,
            'refunded_cents' => 0,
            'installment_label' => 'Échéance '.$installment->position.' sur '.$count,
        ]);
    }

    /** "R-01A1D769-2": stable for a given payment, so printing it twice gives the same number. */
    private function number(CourseEnrollment $enrollment, int $position): string
    {
        return 'R-'.mb_strtoupper(mb_substr(str_replace('-', '', $enrollment->id), 0, 8)).'-'.$position;
    }

    /** @param array{number: string, paid_at: mixed, amount_cents: int, refunded_cents: int, installment_label: ?string} $receipt */
    private function receipt(CourseEnrollment $enrollment, array $receipt): Response
    {
        $enrollment->loadMissing(['cohort', 'user']);

        return response()->view('course-receipt', [
            'enrollment' => $enrollment,
            'cohort' => $enrollment->cohort,
            'receipt' => $receipt,
        ])->withHeaders([
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; frame-ancestors 'self'",
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
