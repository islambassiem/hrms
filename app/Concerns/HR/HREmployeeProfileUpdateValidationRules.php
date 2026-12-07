<?php

declare(strict_types=1);

namespace App\Concerns\HR;

use App\Enums\OrganizationalUnitTypeEnum;
use App\Models\Employee\Employee;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait HREmployeeProfileUpdateValidationRules
{
    /**
     * @return array<string, array<mixed>|ValidationRule|string>
     */
    public function baseRules(): array
    {
        return [
            'head_id' => ['nullable', 'integer', Rule::exists('employees', 'id')],
            'employee_code' => ['required', 'string', 'max:30'],
            'first_name_ar' => ['required', 'string', 'min:2', 'max:30'],
            'middle_name_ar' => ['nullable', 'string', 'max:30'],
            'third_name_ar' => ['nullable', 'string', 'max:30'],
            'last_name_ar' => ['required', 'string', 'min:2', 'max:30'],
            'first_name_en' => ['required', 'string', 'min:2', 'max:30'],
            'middle_name_en' => ['nullable', 'string', 'max:30'],
            'third_name_en' => ['nullable', 'string', 'max:30'],
            'last_name_en' => ['required', 'string', 'min:2', 'max:30'],
            'gender_id' => ['required', 'integer', Rule::exists('lookup_genders', 'id')],
            'nationality_id' => ['required', 'integer', Rule::exists('lookup_countries', 'id')],
            'category_id' => ['required', 'integer', Rule::exists('lookup_categories', 'id')],
            'department_id' => [
                'required',
                'integer',
                Rule::exists('organizational_units', 'id')->where(
                    'type',
                    OrganizationalUnitTypeEnum::DEPARTMENT->value,
                ),
            ],
            'marital_status_id' => ['nullable', 'integer', Rule::exists('lookup_marital_statuses', 'id')],
            'religion_id' => ['nullable', 'integer', Rule::exists('lookup_religions', 'id')],
            'special_need_id' => ['nullable', 'integer', Rule::exists('lookup_special_needs', 'id')],
            'place_of_birth_id' => ['nullable', 'integer', Rule::exists('lookup_countries', 'id')],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['required', Rule::date()->nowOrPast()],
            'joining_date' => ['required', Rule::date()],
            'leaving_date' => ['nullable', Rule::date()->after('joining_date')],
            'home_telephone_number' => ['nullable', 'string', 'max:30'],
            'home_country_identity' => ['nullable', 'string', 'max:30'],
            'blood_type' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, array<mixed>|ValidationRule|string>
     */
    public function createRules(): array
    {
        return self::baseRules();
    }

    /**
     * @return array<string, array<mixed>|ValidationRule|string>
     */
    public function updateRules(Employee $employee): array
    {
        return [
            ...self::baseRules(),
            'employee_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('employees', 'employee_code')->ignore($employee->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('employees', 'email')->ignore($employee->id),
            ],
            'official_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],
        ];
    }
}
