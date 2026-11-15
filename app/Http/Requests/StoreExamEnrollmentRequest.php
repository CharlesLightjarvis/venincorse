<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use App\Models\ExamCohort;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreExamEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionEnum::EnrollInExams->value) ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'cohort_id' => ['required', 'integer', 'exists:exam_cohorts,id'],
            'goal' => ['required', 'string', 'min:5', 'max:2000', 'regex:/(?:\p{L}.*){3}/su'],
            'exam_date' => ['nullable', 'date_format:Y-m-d', 'after:today'],
            'timezone' => ['required', 'timezone:all_with_bc'],
            'terms' => ['required', 'accepted'],
            'early_start' => ['boolean'],
        ];
    }

    /**
     * The group must end before the exam, and one starting within the 14-day withdrawal period may only start early
     * at the student's express request (Code de la consommation, art. L221-25).
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $cohort = $this->cohort();
                if (! $cohort) {
                    return;
                }
                if ($this->filled('exam_date') && ! $validator->errors()->has('exam_date')
                    && CarbonImmutable::parse($this->string('exam_date')->toString(), (string) config('trials.timezone'))->lte($cohort->ends_at)) {
                    $validator->errors()->add('exam_date', __('exams.exam_date_too_early', [], 'fr'));
                }
                if ($cohort->starts_at->lt(now()->addDays((int) config('exams.withdrawal_days'))) && ! $this->boolean('early_start')) {
                    $validator->errors()->add('early_start', __('exams.early_start_required', [], 'fr'));
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cohort_id.*' => __('exams.cohort_unavailable', [], 'fr'),
            'goal.*' => __('exams.goal_invalid', [], 'fr'),
            'exam_date.*' => __('exams.exam_date_invalid', [], 'fr'),
            'timezone.*' => __('exams.timezone_invalid', [], 'fr'),
            'terms.*' => __('exams.terms_required', [], 'fr'),
        ];
    }

    public function cohort(): ?ExamCohort
    {
        return ExamCohort::query()->find($this->integer('cohort_id'));
    }

    /** @return array{goal: string, exam_date: ?string, timezone: string, early_start: bool} */
    public function enrollment(): array
    {
        return [
            'goal' => $this->string('goal')->toString(),
            'exam_date' => $this->filled('exam_date') ? $this->string('exam_date')->toString() : null,
            'timezone' => $this->string('timezone')->toString(),
            'early_start' => $this->boolean('early_start'),
        ];
    }
}
