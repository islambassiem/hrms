<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Enums\EmployeeRankTypeEnum;
use App\Enums\IdentityTypeEnum;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Http\Resources\Lookup\QualificationFormDropdown;
use App\Models\Employee\Employee;
use App\Models\Leave\LeavePolicy;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use App\Models\Lookup\Category;
use App\Models\Lookup\Country;
use App\Models\Lookup\Gender;
use App\Models\Lookup\IdentityType;
use App\Models\Lookup\JobTitle;
use App\Models\Lookup\MaritalStatus;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Lookup\Religion;
use App\Models\Lookup\SpecialNeed;
use App\Models\Organization\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

final class HREmployeeOnboardingFormDropdown
{
    /**
     * @return array<string, mixed>
     */
    public function dropdowns(): array
    {
        return [
            'genders' => $this->options(Gender::query()->orderBy('sort_order')->orderBy('id')->get()),
            'nationalities' => $this->options(Country::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()),
            'categories' => $this->options(Category::query()->orderBy('sort_order')->orderBy('id')->get()),
            'departments' => $this->options(
                OrganizationalUnit::query()
                    ->where('type', OrganizationalUnitTypeEnum::DEPARTMENT->value)
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get(),
            ),
            'managers' => HREmployeeOnboardingManagerOptionResource::collection(
                Employee::query()
                    ->where('is_active', true)
                    ->orderBy('first_name_en')
                    ->orderBy('last_name_en')
                    ->get(),
            )->resolve(),
            'maritalStatuses' => $this->options(MaritalStatus::query()->orderBy('sort_order')->orderBy('id')->get()),
            'religions' => $this->options(Religion::query()->orderBy('sort_order')->orderBy('id')->get()),
            'specialNeeds' => $this->options(SpecialNeed::query()->orderBy('sort_order')->orderBy('id')->get()),
            'jobTitles' => $this->options(JobTitle::query()->orderBy('sort_order')->orderBy('id')->get()),
            'organizations' => $this->options(Organization::query()->orderBy('name_en')->orderBy('id')->get()),
            'leavePolicies' => $this->options(LeavePolicy::query()->orderBy('name_en')->orderBy('id')->get()),
            'primaryIdentityTypes' => $this->options(
                IdentityType::query()
                    ->whereIn('id', [
                        IdentityTypeEnum::NATIONAL_IDENTITY->value,
                        IdentityTypeEnum::IQAMA->value,
                    ])
                    ->orderBy('id')
                    ->get(),
            ),
            'passportIdentityType' => HREmployeeOnboardingOptionResource::make(
                IdentityType::query()->findOrFail(IdentityTypeEnum::PASSPORT->value),
            )->resolve(),
            'iqamaIdentityTypeId' => IdentityTypeEnum::IQAMA->value,
            'iqamaEarliestExpiryDate' => CarbonImmutable::tomorrow()->toDateString(),
            'academicRanks' => $this->options(AcademicRank::query()->orderBy('sort_order')->orderBy('id')->get()),
            'administrativeRanks' => $this->options(AdministrativeRank::query()->orderBy('sort_order')->orderBy('id')->get()),
            'rankTypes' => [
                [
                    'value' => EmployeeRankTypeEnum::ACADEMIC->value,
                    'name' => __('Academic rank'),
                ],
                [
                    'value' => EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                    'name' => __('Administrative rank'),
                ],
            ],
            'qualification' => resolve(QualificationFormDropdown::class)->dropdowns(),
        ];
    }

    /**
     * @param  iterable<Model>  $models
     * @return list<array{id: int, name: string}>
     */
    private function options(iterable $models): array
    {
        /** @var list<array{id: int, name: string}> $options */
        $options = HREmployeeOnboardingOptionResource::collection($models)->resolve();

        return $options;
    }
}
