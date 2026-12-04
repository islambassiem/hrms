<?php

declare(strict_types=1);

namespace App\Queries\HR;

use App\Data\HR\HREmployeeDirectoryFiltersData;
use App\Models\Employee\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class HREmployeeDirectoryQuery
{
    /**
     * @return Builder<Employee>
     */
    public function run(HREmployeeDirectoryFiltersData $filters): Builder
    {
        $departmentIds = array_values(array_unique([
            ...($filters->entityIds ?? []),
            ...($filters->departmentIds ?? []),
        ]));

        $query = Employee::query()
            ->with([
                'department:id,name_en,name_ar',
                'gender:id,name_en,name_ar',
                'iqama',
                'user:id,email',
            ])
            ->when(
                $departmentIds !== [],
                fn (Builder $employees): Builder => $employees->whereIn('department_id', $departmentIds),
            )
            ->when(
                $filters->genderIds !== null && $filters->genderIds !== [],
                fn (Builder $employees): Builder => $employees->whereIn('gender_id', $filters->genderIds),
            )
            ->when(
                $filters->categoryIds !== null && $filters->categoryIds !== [],
                fn (Builder $employees): Builder => $employees->whereIn('category_id', $filters->categoryIds),
            )
            ->when(
                $filters->nationalityIds !== null && $filters->nationalityIds !== [],
                fn (Builder $employees): Builder => $employees->whereIn('nationality_id', $filters->nationalityIds),
            )
            ->when(
                $filters->scientificDegreeIds !== null && $filters->scientificDegreeIds !== [],
                fn (Builder $employees): Builder => $employees->whereHas(
                    'qualifications',
                    fn (Builder $qualifications): Builder => $qualifications->whereIn(
                        'scientific_degree_id',
                        $filters->scientificDegreeIds,
                    ),
                ),
            )
            ->when(
                $filters->sponsorshipIds !== null && $filters->sponsorshipIds !== [],
                fn (Builder $employees): Builder => $employees->whereHas(
                    'sponsorship',
                    fn (Builder $sponsorship): Builder => $sponsorship->whereIn(
                        'organization_id',
                        $filters->sponsorshipIds,
                    ),
                ),
            )
            ->when(
                $filters->isActive !== null,
                fn (Builder $employees): Builder => $employees->where('is_active', $filters->isActive),
            )
            ->when(
                $filters->employmentStartDate instanceof CarbonImmutable,
                function (Builder $employees) use ($filters): Builder {
                    $startDate = $filters->employmentStartDate?->toDateString();

                    return $employees->where(function (Builder $employment) use ($startDate): void {
                        $employment
                            ->whereNull('leaving_date')
                            ->orWhereDate('leaving_date', '>=', $startDate);
                    });
                },
            )
            ->when(
                $filters->employmentEndDate instanceof CarbonImmutable,
                fn (Builder $employees): Builder => $employees->whereDate(
                    'joining_date',
                    '<=',
                    $filters->employmentEndDate?->toDateString(),
                ),
            )
            ->orderBy('employee_code')
            ->orderBy('id');

        $search = trim($filters->search ?? '');
        $searchTerms = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($searchTerms === false ? [] : $searchTerms as $searchTerm) {
            $pattern = "%{$searchTerm}%";

            $query->where(function (Builder $employees) use ($pattern): void {
                $employees
                    ->where('employee_code', 'like', $pattern)
                    ->orWhere('phone', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('first_name_en', 'like', $pattern)
                    ->orWhere('middle_name_en', 'like', $pattern)
                    ->orWhere('third_name_en', 'like', $pattern)
                    ->orWhere('last_name_en', 'like', $pattern)
                    ->orWhere('first_name_ar', 'like', $pattern)
                    ->orWhere('middle_name_ar', 'like', $pattern)
                    ->orWhere('third_name_ar', 'like', $pattern)
                    ->orWhere('last_name_ar', 'like', $pattern)
                    ->orWhereHas(
                        'iqama',
                        fn (Builder $identities): Builder => $identities
                            ->where('identity_number', 'like', $pattern),
                    )
                    ->orWhereHas(
                        'user',
                        fn (Builder $users): Builder => $users->where('email', 'like', $pattern),
                    );
            });
        }

        return $query;
    }
}
