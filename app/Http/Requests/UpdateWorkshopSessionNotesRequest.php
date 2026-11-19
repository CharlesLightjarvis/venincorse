<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\PermissionEnum;
use App\Models\WorkshopSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class UpdateWorkshopSessionNotesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(PermissionEnum::ManageWorkshops->value) ?? false;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'summary' => ['nullable', 'string', 'max:5000'],
            'homework' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return list<callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                /** @var WorkshopSession $session */
                $session = $this->route('session');
                $session->loadMissing('cohort');

                if ($session->cohort->isCancelled() || $session->isCancelled()) {
                    $validator->errors()->add('summary', __('courses.session_notes_cancelled', [], 'fr'));
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'summary.*' => __('courses.session_notes_invalid', [], 'fr'),
            'homework.*' => __('courses.session_notes_invalid', [], 'fr'),
        ];
    }

    /** @return array{summary: ?string, homework: ?string} */
    public function notes(): array
    {
        return [
            'summary' => $this->string('summary')->trim()->toString() ?: null,
            'homework' => $this->string('homework')->trim()->toString() ?: null,
        ];
    }
}
