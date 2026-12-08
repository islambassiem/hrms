<?php

declare(strict_types=1);

namespace App\Actions\Employee;

use App\Actions\Leave\EmployeeLeavePolicyCreateAction;
use App\Actions\Qualification\QualificationCreateAction;
use App\Concerns\Employee\EmployeeOnboardingValidationRules;
use App\Data\Employee\AddressData;
use App\Data\Employee\EmployeeData;
use App\Data\Employee\EmployeeOnboardingAddressData;
use App\Data\Employee\EmployeeOnboardingData;
use App\Data\Employee\EmployeeOnboardingIdentityData;
use App\Data\Employee\EmployeeOnboardingProfileData;
use App\Data\Employee\EmployeeOnboardingQualificationData;
use App\Data\Employee\EmployeeOnboardingRankData;
use App\Data\Employee\EmployeeRankData;
use App\Data\Employee\IdentityData;
use App\Data\Employee\JobTitleData;
use App\Data\Employee\OrganizationData;
use App\Data\Leave\EmployeeLeavePolicyData;
use App\Data\Qualification\QualificationData;
use App\Models\Employee\Employee;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

final class EmployeeOnboardingCreateAction
{
    use EmployeeOnboardingValidationRules;

    public function handle(EmployeeOnboardingData $data): Employee
    {
        Validator::make(
            $this->validationPayload($data),
            $this->createRules(),
        )->validate();

        return DB::transaction(function () use ($data): Employee {
            $user = User::query()->create([
                'name' => $this->englishFullName($data->employee),
                'email' => $data->employee->email,
                'password' => Hash::make($data->identity->identity_number),
            ]);

            $employee = resolve(EmployeeCreateAction::class)->handle(
                $this->employeeData($data->employee, $user),
            );

            resolve(IdentityCreateAction::class)->handle(new IdentityData(
                employee_id: $employee->id,
                identity_type_id: $data->identity->type->value,
                identity_number: $data->identity->identity_number,
                place_of_issue: $data->identity->place_of_issue,
                issue_date: $data->identity->issue_date,
                expiry_date: $data->identity->expiry_date,
            ));

            if ($data->passport instanceof EmployeeOnboardingIdentityData) {
                resolve(IdentityCreateAction::class)->handle(new IdentityData(
                    employee_id: $employee->id,
                    identity_type_id: $data->passport->type->value,
                    identity_number: $data->passport->identity_number,
                    place_of_issue: $data->passport->place_of_issue,
                    issue_date: $data->passport->issue_date,
                    expiry_date: $data->passport->expiry_date,
                ));
            }

            resolve(JobTitleCreateAction::class)->handle(new JobTitleData(
                employee_id: $employee->id,
                job_title_id: $data->job_title_id,
                start_date: $data->employee->joining_date,
            ));

            resolve(OrganizationCreateAction::class)->handle(new OrganizationData(
                employee_id: $employee->id,
                organization_id: $data->organization_id,
                start_date: $data->employee->joining_date,
                end_date: null,
            ));

            resolve(EmployeeLeavePolicyCreateAction::class)->handle(new EmployeeLeavePolicyData(
                employee_id: $employee->id,
                leave_policy_id: $data->leave_policy_id,
                start_date: $data->employee->joining_date,
            ));

            if ($data->address instanceof EmployeeOnboardingAddressData) {
                resolve(AddressCreateAction::class)->handle(new AddressData(
                    employee_id: $employee->id,
                    short_address: $data->address->short_address,
                    building_number: $data->address->building_number,
                    street: $data->address->street,
                    secondary_number: $data->address->secondary_number,
                    district: $data->address->district,
                    postal_code: $data->address->postal_code,
                    city: $data->address->city,
                ));
            }

            if ($data->rank instanceof EmployeeOnboardingRankData) {
                resolve(EmployeeRankCreateAction::class)->handle(new EmployeeRankData(
                    employee_id: $employee->id,
                    type: $data->rank->type,
                    start_date: $data->employee->joining_date,
                    academic_rank_id: $data->rank->academic_rank_id,
                    administrative_rank_id: $data->rank->administrative_rank_id,
                ));
            }

            foreach ($data->qualifications as $qualification) {
                resolve(QualificationCreateAction::class)->handle(new QualificationData(
                    employee_id: $employee->id,
                    major_id: $qualification->major_id,
                    minor_id: $qualification->minor_id,
                    educational_sublevel_id: $qualification->educational_sublevel_id,
                    included_specialty_id: $qualification->included_specialty_id,
                    institution_name: $qualification->institution_name,
                    college_name: $qualification->college_name,
                    scientific_degree_id: $qualification->scientific_degree_id,
                    graduation_date: $qualification->graduation_date,
                    graduation_country_id: $qualification->graduation_country_id,
                    is_last_qualification: $qualification->is_last_qualification,
                    rating_id: $qualification->rating_id,
                    gpa: $qualification->gpa,
                    gpa_type_id: $qualification->gpa_type_id,
                    study_type_id: $qualification->study_type_id,
                    city: $qualification->city,
                    is_authenticated: false,
                ));
            }

            return $employee;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function validationPayload(EmployeeOnboardingData $data): array
    {
        return [
            'employee' => $data->employee->toArray(),
            'identity' => [
                'type' => $data->identity->type->value,
                'identity_number' => $data->identity->identity_number,
                'place_of_issue' => $data->identity->place_of_issue,
                'issue_date' => $data->identity->issue_date?->toDateString(),
                'expiry_date' => $data->identity->expiry_date->toDateString(),
            ],
            'passport' => $data->passport instanceof EmployeeOnboardingIdentityData ? [
                'type' => $data->passport->type->value,
                'identity_number' => $data->passport->identity_number,
                'place_of_issue' => $data->passport->place_of_issue,
                'issue_date' => $data->passport->issue_date?->toDateString(),
                'expiry_date' => $data->passport->expiry_date->toDateString(),
            ] : null,
            'address' => $data->address?->toArray(),
            'rank' => $data->rank instanceof EmployeeOnboardingRankData ? [
                'type' => $data->rank->type->value,
                'academic_rank_id' => $data->rank->academic_rank_id,
                'administrative_rank_id' => $data->rank->administrative_rank_id,
            ] : null,
            'qualifications' => array_map(
                fn (EmployeeOnboardingQualificationData $qualification): array => $qualification->toArray(),
                $data->qualifications,
            ),
            'job_title_id' => $data->job_title_id,
            'organization_id' => $data->organization_id,
            'leave_policy_id' => $data->leave_policy_id,
        ];
    }

    private function employeeData(EmployeeOnboardingProfileData $profile, User $user): EmployeeData
    {
        return new EmployeeData(
            user_id: $user->id,
            head_id: $profile->head_id,
            employee_code: $profile->employee_code,
            first_name_ar: $profile->first_name_ar,
            middle_name_ar: $profile->middle_name_ar,
            third_name_ar: $profile->third_name_ar,
            last_name_ar: $profile->last_name_ar,
            first_name_en: $profile->first_name_en,
            middle_name_en: $profile->middle_name_en,
            third_name_en: $profile->third_name_en,
            last_name_en: $profile->last_name_en,
            gender_id: $profile->gender_id,
            nationality_id: $profile->nationality_id,
            category_id: $profile->category_id,
            department_id: $profile->department_id,
            marital_status_id: $profile->marital_status_id,
            religion_id: $profile->religion_id,
            special_need_id: $profile->special_need_id,
            place_of_birth_id: $profile->place_of_birth_id,
            email: $profile->email,
            phone: $profile->phone,
            date_of_birth: $profile->date_of_birth,
            joining_date: $profile->joining_date,
            home_telephone_number: $profile->home_telephone_number,
            home_country_identity: $profile->home_country_identity,
            blood_type: $profile->blood_type,
            is_active: true,
        );
    }

    private function englishFullName(EmployeeOnboardingProfileData $profile): string
    {
        return implode(' ', array_filter([
            $profile->first_name_en,
            $profile->middle_name_en,
            $profile->third_name_en,
            $profile->last_name_en,
        ]));
    }
}
