<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeJobTitle;
use App\Models\Employee\EmployeeOrganization;
use App\Models\Employee\EmployeeRank;
use App\Models\Leave\EmployeeLeavePolicy;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Employee
 */
final class HREmployeeEditResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $sponsorship = $this->relationLoaded('sponsorship')
            ? $this->sponsorship
            : null;
        $user = $this->relationLoaded('user') ? $this->user : null;
        $jobTitle = $this->relationLoaded('latestCurrentJobTitle')
            ? $this->latestCurrentJobTitle
            : null;
        $leavePolicy = $this->relationLoaded('latestCurrentLeavePolicy')
            ? $this->latestCurrentLeavePolicy
            : null;
        $academicRank = $this->relationLoaded('latestCurrentAcademicRank')
            ? $this->latestCurrentAcademicRank
            : null;
        $administrativeRank = $this->relationLoaded('latestCurrentAdministrativeRank')
            ? $this->latestCurrentAdministrativeRank
            : null;

        return [
            'id' => $this->id,
            'profile' => [
                'headId' => $this->head_id,
                'employeeCode' => $this->employee_code,
                'firstNameAr' => $this->first_name_ar,
                'middleNameAr' => $this->middle_name_ar,
                'thirdNameAr' => $this->third_name_ar,
                'lastNameAr' => $this->last_name_ar,
                'firstNameEn' => $this->first_name_en,
                'middleNameEn' => $this->middle_name_en,
                'thirdNameEn' => $this->third_name_en,
                'lastNameEn' => $this->last_name_en,
                'genderId' => $this->gender_id,
                'nationalityId' => $this->nationality_id,
                'categoryId' => $this->category_id,
                'departmentId' => $this->department_id,
                'personalEmail' => $this->email,
                'officialEmail' => $user instanceof User ? $user->email : null,
                'phone' => $this->phone,
                'dateOfBirth' => $this->dateString($this->date_of_birth),
                'joiningDate' => $this->dateString($this->joining_date),
                'leavingDate' => $this->dateString($this->leaving_date),
                'homeTelephoneNumber' => $this->home_telephone_number,
                'homeCountryIdentity' => $this->home_country_identity,
                'bloodType' => $this->blood_type,
                'isActive' => (bool) $this->is_active,
            ],
            'sponsorship' => $sponsorship instanceof EmployeeOrganization ? [
                'organizationId' => $sponsorship->organization_id,
                'startDate' => $this->dateString($sponsorship->start_date),
            ] : null,
            'jobTitle' => $jobTitle instanceof EmployeeJobTitle ? [
                'id' => $jobTitle->job_title_id,
                'name' => $jobTitle->jobTitle?->name,
                'startDate' => $this->dateString($jobTitle->start_date),
            ] : null,
            'leavePolicy' => $leavePolicy instanceof EmployeeLeavePolicy ? [
                'id' => $leavePolicy->leave_policy_id,
                'name' => $leavePolicy->policy?->name,
                'startDate' => $this->dateString($leavePolicy->start_date),
            ] : null,
            'academicRank' => $academicRank instanceof EmployeeRank ? [
                'id' => $academicRank->academic_rank_id,
                'name' => $academicRank->academicRank?->name,
                'startDate' => $this->dateString($academicRank->start_date),
            ] : null,
            'administrativeRank' => $administrativeRank instanceof EmployeeRank ? [
                'id' => $administrativeRank->administrative_rank_id,
                'name' => $administrativeRank->administrativeRank?->name,
                'startDate' => $this->dateString($administrativeRank->start_date),
            ] : null,
        ];
    }

    private function dateString(DateTimeInterface|string|null $date): ?string
    {
        if ($date === null) {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return CarbonImmutable::parse($date)->toDateString();
    }
}
