<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\ExamSessionKind;
use App\Enums\PermissionEnum;
use App\Models\ExamSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ExamCohortResource extends JsonResource
{
    /**
     * @param  bool  $showMeetingUrls  Exposes the visio links (teacher, or confirmed student of a group not yet over).
     * @param  bool  $showSessionNotes  Exposes each session's summary and homework (teacher, or confirmed student).
     */
    public function __construct(
        mixed $resource,
        private readonly bool $showMeetingUrls = false,
        private readonly bool $showSessionNotes = false,
    ) {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $isManager = $request->user()?->can(PermissionEnum::ManageExams->value) ?? false;
        $showMeetingUrls = $this->showMeetingUrls || $isManager;
        $showNotes = $this->showSessionNotes || $isManager;

        return [
            'id' => $this->id,
            'title' => $this->resource->title(),
            'provider' => $this->provider->value,
            'provider_label' => $this->provider->label(),
            'level' => $this->level->value,
            'scope' => $this->scope->value,
            'scope_label' => $this->scope->label(),
            'format' => $this->format->value,
            'format_label' => $this->format->label(),
            'pace' => $this->pace->value,
            'pace_label' => $this->pace->label(),
            'weekdays' => $this->pace->weekdays(),
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'capacity' => $this->capacity,
            'seats_left' => $this->resource->seatsLeft(),
            'is_bookable' => $this->resource->isBookable(),
            'price_cents' => $this->price_cents,
            'currency' => $this->currency,
            'is_published' => $this->is_published,
            'has_started' => $this->resource->hasStarted(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'sessions_count' => $this->whenCounted('sessions'),
            'mock_sessions_count' => $this->whenLoaded('sessions', fn (): int => $this->sessions->filter(fn (ExamSession $session): bool => $session->kind === ExamSessionKind::Mock)->count()),
            'sessions' => $this->whenLoaded('sessions', fn (): array => $this->sessions->map(fn (ExamSession $session): array => [
                'id' => $session->id,
                'position' => $session->position,
                'kind' => $session->kind->value,
                'kind_label' => $session->kind->label(),
                'starts_at' => $session->starts_at->toIso8601String(),
                'duration_minutes' => $session->duration_minutes,
                'meeting_url' => $showMeetingUrls ? $session->meeting_url : null,
                'cancelled_at' => $session->cancelled_at?->toIso8601String(),
                'cancellation_reason' => $session->cancellation_reason,
                'summary' => $showNotes ? $session->summary : null,
                'homework' => $showNotes ? $session->homework : null,
                'attendances' => $isManager && $session->relationLoaded('attendances')
                    ? $session->attendances->map(fn ($attendance): array => [
                        'enrollment_id' => $attendance->exam_enrollment_id,
                        'status' => $attendance->status->value,
                    ])->all()
                    : null,
            ])->all()),
            'meeting_url' => $this->when($showMeetingUrls, $this->meeting_url),
        ];
    }
}
