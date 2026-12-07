<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Concerns\HR\HREmployeeProfileUpdateValidationRules;
use App\Enums\EmployeeRankTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateHREmployeeRequest extends FormRequest
{
    use HREmployeeProfileUpdateValidationRules;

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
        $employee = $this->route('employee');

        abort_unless($employee instanceof Employee, 404);

        return [
            ...$this->updateRules($employee),
            'is_active' => ['prohibited'],
            'marital_status_id' => ['prohibited'],
            'religion_id' => ['prohibited'],
            'special_need_id' => ['prohibited'],
            'place_of_birth_id' => ['prohibited'],
            'organization_id' => [
                'nullable',
                'integer',
                'required_with:organization_start_date',
                Rule::exists('organizations', 'id'),
            ],
            'organization_start_date' => ['nullable', 'date', 'required_with:organization_id'],
            'job_title_id' => [
                'nullable',
                'integer',
                'required_with:job_title_effective_date',
                Rule::exists('lookup_job_titles', 'id'),
            ],
            'job_title_effective_date' => ['nullable', 'date', 'required_with:job_title_id'],
            'leave_policy_id' => [
                'nullable',
                'integer',
                'required_with:leave_policy_effective_date',
                Rule::exists('leave_policies', 'id'),
            ],
            'leave_policy_effective_date' => ['nullable', 'date', 'required_with:leave_policy_id'],
            'rank_type' => ['nullable', Rule::enum(EmployeeRankTypeEnum::class)],
            'academic_rank_id' => [
                'nullable',
                'integer',
                'required_if:rank_type,'.EmployeeRankTypeEnum::ACADEMIC->value,
                'prohibited_unless:rank_type,'.EmployeeRankTypeEnum::ACADEMIC->value,
                Rule::exists('lookup_academic_ranks', 'id'),
            ],
            'administrative_rank_id' => [
                'nullable',
                'integer',
                'required_if:rank_type,'.EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                'prohibited_unless:rank_type,'.EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                Rule::exists('lookup_administrative_ranks', 'id'),
            ],
            'rank_effective_date' => [
                'nullable',
                'date',
                'required_with:rank_type',
                'prohibited_unless:rank_type,'
                    .EmployeeRankTypeEnum::ACADEMIC->value.','
                    .EmployeeRankTypeEnum::ADMINISTRATIVE->value,
            ],
        ];
    }
}
