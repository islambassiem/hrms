<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Concerns\AttachmentValidationRules;
use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class HREmployeeQualificationAttachmentRequest extends FormRequest
{
    use AttachmentValidationRules;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(PermissionEnum::HR_PAGE->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->attachmentRules();
    }
}
