<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Concerns\Qualification\QualificationValidationRules;
use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\Qualifications\Qualification;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateHREmployeeQualificationRequest extends FormRequest
{
    use QualificationValidationRules;

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(PermissionEnum::HR_PAGE->value);
    }

    protected function prepareForValidation(): void
    {
        $employee = $this->route('employee');
        $qualification = $this->route('qualification');

        if (! $employee instanceof Employee) {
            return;
        }

        $this->merge([
            'employee_id' => $employee->id,
            'is_authenticated' => $qualification instanceof Qualification
                ? $qualification->is_authenticated
                : false,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->updateRules();
    }
}
