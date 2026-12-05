<?php

declare(strict_types=1);

namespace App\Concerns\Employee;

use App\Enums\EmployeeRankTypeEnum;
use App\Enums\IdentityTypeEnum;
use App\Enums\OrganizationalUnitTypeEnum;
use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;

trait EmployeeOnboardingValidationRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function createRules(): array
    {
        return [
            'employee' => ['required', 'array'],
            'employee.employee_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('employees', 'employee_code'),
            ],
            'employee.head_id' => ['nullable', 'integer', Rule::exists('employees', 'id')],
            'employee.first_name_ar' => ['required', 'string', 'min:2', 'max:30'],
            'employee.middle_name_ar' => ['nullable', 'string', 'max:30'],
            'employee.third_name_ar' => ['nullable', 'string', 'max:30'],
            'employee.last_name_ar' => ['required', 'string', 'min:2', 'max:30'],
            'employee.first_name_en' => ['required', 'string', 'min:2', 'max:30'],
            'employee.middle_name_en' => ['nullable', 'string', 'max:30'],
            'employee.third_name_en' => ['nullable', 'string', 'max:30'],
            'employee.last_name_en' => ['required', 'string', 'min:2', 'max:30'],
            'employee.gender_id' => ['required', 'integer', Rule::exists('lookup_genders', 'id')],
            'employee.nationality_id' => ['required', 'integer', Rule::exists('lookup_countries', 'id')],
            'employee.category_id' => ['required', 'integer', Rule::exists('lookup_categories', 'id')],
            'employee.department_id' => [
                'required',
                'integer',
                Rule::exists('organizational_units', 'id')
                    ->where('type', OrganizationalUnitTypeEnum::DEPARTMENT->value),
            ],
            'employee.email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
                Rule::unique('employees', 'email'),
            ],
            'employee.date_of_birth' => ['required', Rule::date()->nowOrPast()],
            'employee.joining_date' => ['required', Rule::date()],
            'employee.marital_status_id' => ['nullable', 'integer', Rule::exists('lookup_marital_statuses', 'id')],
            'employee.religion_id' => ['nullable', 'integer', Rule::exists('lookup_religions', 'id')],
            'employee.special_need_id' => ['nullable', 'integer', Rule::exists('lookup_special_needs', 'id')],
            'employee.place_of_birth_id' => ['nullable', 'integer', Rule::exists('lookup_countries', 'id')],
            'employee.phone' => ['nullable', 'string', 'max:30'],
            'employee.home_telephone_number' => ['nullable', 'string', 'max:30'],
            'employee.home_country_identity' => ['nullable', 'string', 'max:30'],
            'employee.blood_type' => ['nullable', 'string', 'max:30'],
            'identity' => ['required', 'array'],
            'identity.type' => [
                'required',
                Rule::in([
                    IdentityTypeEnum::NATIONAL_IDENTITY->value,
                    IdentityTypeEnum::IQAMA->value,
                ]),
            ],
            'identity.identity_number' => [
                'required',
                'string',
                'max:15',
                Rule::when(
                    fn (Fluent $input): bool => $this->hasIqamaPrimaryIdentity($input),
                    'digits:10',
                ),
                Rule::unique('employee_identities', 'identity_number'),
            ],
            'identity.place_of_issue' => ['nullable', 'string', 'max:255'],
            'identity.issue_date' => ['nullable', Rule::date()->nowOrPast()],
            'identity.expiry_date' => [
                'required',
                Rule::date()->after('identity.issue_date'),
                Rule::when(
                    fn (Fluent $input): bool => $this->hasIqamaPrimaryIdentity($input),
                    [Rule::date()->afterToday()],
                ),
            ],
            'passport' => ['nullable', 'array'],
            'passport.type' => [
                'required_with:passport',
                Rule::in([IdentityTypeEnum::PASSPORT->value]),
            ],
            'passport.identity_number' => [
                'required_with:passport',
                'string',
                'max:15',
                Rule::unique('employee_identities', 'identity_number'),
            ],
            'passport.place_of_issue' => ['nullable', 'string', 'max:255'],
            'passport.issue_date' => ['nullable', Rule::date()->nowOrPast()],
            'passport.expiry_date' => ['required_with:passport', Rule::date()->after('passport.issue_date')],
            'job_title_id' => ['required', 'integer', Rule::exists('lookup_job_titles', 'id')],
            'organization_id' => ['required', 'integer', Rule::exists('organizations', 'id')],
            'leave_policy_id' => ['required', 'integer', Rule::exists('leave_policies', 'id')],
            'address' => ['nullable', 'array'],
            'address.short_address' => [
                'required_with:address',
                'string',
                'max:255',
                Rule::unique('employee_addresses', 'short_address'),
            ],
            'address.building_number' => ['nullable', 'string', 'max:255'],
            'address.street' => ['nullable', 'string', 'max:255'],
            'address.secondary_number' => ['nullable', 'string', 'max:255'],
            'address.district' => ['nullable', 'string', 'max:255'],
            'address.postal_code' => ['nullable', 'string', 'max:255'],
            'address.city' => ['nullable', 'string', 'max:255'],
            'rank' => ['nullable', 'array'],
            'rank.type' => ['required_with:rank', Rule::enum(EmployeeRankTypeEnum::class)],
            'rank.academic_rank_id' => [
                'nullable',
                'integer',
                'required_if:rank.type,'.EmployeeRankTypeEnum::ACADEMIC->value,
                'prohibited_unless:rank.type,'.EmployeeRankTypeEnum::ACADEMIC->value,
                Rule::exists('lookup_academic_ranks', 'id'),
            ],
            'rank.administrative_rank_id' => [
                'nullable',
                'integer',
                'required_if:rank.type,'.EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                'prohibited_unless:rank.type,'.EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                Rule::exists('lookup_administrative_ranks', 'id'),
            ],
            'qualifications' => ['nullable', 'array'],
            'qualifications.*.major_id' => [
                'required',
                'integer',
                Rule::exists('lookup_qualifications_specialities', 'id'),
            ],
            'qualifications.*.minor_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_qualifications_specialities', 'id'),
            ],
            'qualifications.*.educational_sublevel_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_qualifications_educational_sublevels', 'id'),
            ],
            'qualifications.*.included_specialty_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_qualifications_included_specializations', 'id'),
            ],
            'qualifications.*.institution_name' => ['nullable', 'string', 'max:255'],
            'qualifications.*.college_name' => ['nullable', 'string', 'max:255'],
            'qualifications.*.scientific_degree_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_qualifications_scientific_degrees', 'id'),
            ],
            'qualifications.*.graduation_date' => ['nullable', Rule::date()],
            'qualifications.*.graduation_country_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_countries', 'id'),
            ],
            'qualifications.*.is_last_qualification' => ['nullable', 'boolean'],
            'qualifications.*.rating_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_qualifications_ratings', 'id'),
            ],
            'qualifications.*.gpa' => ['nullable', 'string', 'max:255'],
            'qualifications.*.gpa_type_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_qualifications_gpa_types', 'id'),
            ],
            'qualifications.*.study_type_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_qualifications_study_types', 'id'),
            ],
            'qualifications.*.city' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @param  Fluent<string, mixed>  $input
     */
    private function hasIqamaPrimaryIdentity(Fluent $input): bool
    {
        $identity = $input->get('identity');

        if (! is_array($identity)) {
            return false;
        }

        $identityType = $identity['type'] ?? null;

        return $identityType === IdentityTypeEnum::IQAMA->value
            || $identityType === (string) IdentityTypeEnum::IQAMA->value;
    }
}
