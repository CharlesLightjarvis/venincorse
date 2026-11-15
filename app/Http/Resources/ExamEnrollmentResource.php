<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\CourseEnrollmentStatus;
use App\Enums\CoursePaymentMethod;
use App\Enums\PermissionEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExamEnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isOwner = $request->user()?->id === $this->user_id;
        $isManager = $request->user()?->can(PermissionEnum::ManageExams->value) ?? false;
        $cohort = $this->cohort;
        $canSeeMeetingLinks = $isManager || ($isOwner && $this->status === CourseEnrollmentStatus::Confirmed && $cohort->ends_at->isFuture());

        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'amount_cents' => $this->amount_cents,
            'currency' => $this->currency,
            'goal' => $this->goal,
            'exam_date' => $this->exam_date?->toDateString(),
            'created_at' => $this->created_at->toIso8601String(),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'expires_at' => $this->expires_at->toIso8601String(),
            'withdrawal_ends_at' => $this->resource->withdrawalEndsAt()->toIso8601String(),
            'can_pay' => $isOwner && $this->resource->isAwaitingPayment(),
            'has_receipt' => $isOwner && $this->resource->hasReceipt(),
            'payment_method' => ($this->payment_method ?? CoursePaymentMethod::Stripe)->value,
            'payment_reference' => $this->when($isManager, $this->payment_reference),
            'cohort' => new ExamCohortResource(
                $cohort,
                $canSeeMeetingLinks,
                $isOwner && $this->status === CourseEnrollmentStatus::Confirmed,
            )->resolve($request),
            'refunded_cents' => $this->refunded_cents,
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'student' => $this->when($isManager, fn (): array => ['name' => $this->user->name, 'email' => $this->user->email]),
            'can_cancel' => $this->when($isManager, fn (): bool => $this->resource->isCancellable()),
            'refundable_cents' => $this->when($isManager, fn (): int => max(0, $this->resource->paidCents() - $this->refunded_cents)),
            'attendances' => $this->whenLoaded('attendances', fn (): array => $this->attendances->map(fn ($attendance): array => [
                'session_id' => $attendance->exam_session_id,
                'status' => $attendance->status->value,
                'session' => null,
            ])->all()),
        ];
    }
}
