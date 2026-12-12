<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexHRShortLeaveRequestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(PermissionEnum::HR_PAGE->value);
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return [
            'employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')],
            'department_id' => [
                'nullable',
                'integer',
                Rule::exists('organizational_units', 'id')
                    ->where('type', OrganizationalUnitTypeEnum::DEPARTMENT->value),
            ],
            'gender_id' => ['nullable', 'integer', Rule::exists('lookup_genders', 'id')],
            'short_leave_type_id' => ['nullable', 'integer', Rule::exists('lookup_short_leave_types', 'id')],
            'status' => ['nullable', Rule::enum(WorkflowActionEnum::class)],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];
    }
}
