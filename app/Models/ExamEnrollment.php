<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CourseEnrollmentStatus;
use App\Enums\CoursePaymentMethod;
use Carbon\CarbonImmutable;
use Database\Factories\ExamEnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A student's seat in an exam preparation group, paid in full through Stripe. Statuses are the courses' ones. */
#[Fillable(['user_id', 'exam_cohort_id', 'status', 'goal', 'exam_date', 'timezone', 'amount_cents', 'currency', 'expires_at', 'checkout_started_at', 'stripe_session_id', 'checkout_url', 'paid_at', 'refunded_cents', 'cancelled_at', 'cancellation_reason', 'terms_accepted_at', 'terms_version', 'early_start_requested_at', 'payment_method', 'payment_reference'])]
final class ExamEnrollment extends Model
{
    /** @use HasFactory<ExamEnrollmentFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'status' => CourseEnrollmentStatus::class,
            'payment_method' => CoursePaymentMethod::class,
            'exam_date' => 'immutable_date',
            'amount_cents' => 'integer',
            'refunded_cents' => 'integer',
            'expires_at' => 'immutable_datetime',
            'checkout_started_at' => 'immutable_datetime',
            'paid_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'terms_accepted_at' => 'immutable_datetime',
            'early_start_requested_at' => 'immutable_datetime',
        ];
    }

    /** Enrollments that keep a seat: paid or being paid, and unpaid ones still within their payment window. */
    #[Scope]
    protected function holdingSeat(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query
            ->whereIn('status', CourseEnrollmentStatus::seatHoldingCases())
            ->orWhere(fn (Builder $query) => $query
                ->where('status', CourseEnrollmentStatus::Pending)
                ->where('expires_at', '>', now())));
    }

    public function isAwaitingPayment(): bool
    {
        return $this->status === CourseEnrollmentStatus::Pending && $this->expires_at->isFuture();
    }

    /** The legal withdrawal period: 14 days from the enrollment (Code de la consommation, art. L221-18). */
    public function withdrawalEndsAt(): CarbonImmutable
    {
        return ($this->paid_at ?? $this->created_at)->addDays((int) config('exams.withdrawal_days'));
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, [CourseEnrollmentStatus::Confirmed, CourseEnrollmentStatus::PaymentReview], true);
    }

    public function paidCents(): int
    {
        return $this->paid_at === null ? 0 : $this->amount_cents;
    }

    /** Money actually collected from the student, by card or bank transfer (free and transferred seats have none). */
    public function collectsPayment(): bool
    {
        return in_array($this->payment_method ?? CoursePaymentMethod::Stripe, [CoursePaymentMethod::Stripe, CoursePaymentMethod::BankTransfer], true);
    }

    public function hasReceipt(): bool
    {
        return $this->collectsPayment() && $this->paid_at !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(ExamCohort::class, 'exam_cohort_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(ExamSessionAttendance::class);
    }
}
