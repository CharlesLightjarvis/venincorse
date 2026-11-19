<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\CourseFormat;
use App\Enums\PermissionEnum;
use App\Models\WorkshopCohort;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UpdateWorkshopCohortRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionEnum::ManageWorkshops->value) ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'meeting_url' => ['nullable', 'string', 'url:https', 'max:2048'],
            'capacity' => ['required', 'integer', 'min:1', 'max:'.CourseFormat::Group->maxCapacity()],
            'is_published' => ['required', 'boolean'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var WorkshopCohort $cohort */
                $cohort = $this->route('cohort');
                if ($cohort->enrollments()->holdingSeat()->count() > $this->integer('capacity')) {
                    $validator->errors()->add('capacity', __('courses.capacity_below_enrolled', [], 'fr'));
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'meeting_url.*' => __('courses.meeting_url_invalid', [], 'fr'),
            'capacity.*' => __('courses.capacity_invalid', ['max' => CourseFormat::Group->maxCapacity()], 'fr'),
        ];
    }

    /** @return array{meeting_url: ?string, capacity: int, is_published: bool} */
    public function changes(): array
    {
        /** @var WorkshopCohort $cohort */
        $cohort = $this->route('cohort');

        return [
            'meeting_url' => $this->input('meeting_url') ?: null,
            'capacity' => $cohort->format === CourseFormat::Solo ? 1 : $this->integer('capacity'),
            'is_published' => $this->boolean('is_published'),
        ];
    }
}
