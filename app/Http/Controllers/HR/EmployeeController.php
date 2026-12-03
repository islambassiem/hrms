<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Data\HR\HREmployeeDirectoryFiltersData;
use App\Enums\DepartmentTypeEnum;
use App\Http\Requests\HR\IndexHREmployeesRequest;
use App\Http\Resources\HR\HREmployeeDirectoryResource;
use App\Http\Resources\Lookup\IdNameResource;
use App\Lookups\GenderLookup;
use App\Models\Lookup\Category;
use App\Models\Lookup\Country;
use App\Models\Lookup\Department;
use App\Models\Lookup\ScientificDegree;
use App\Models\Organization\Organization;
use App\Queries\HR\HREmployeeDirectoryQuery;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

final class EmployeeController
{
    public function index(
        IndexHREmployeesRequest $request,
        HREmployeeDirectoryQuery $query,
        GenderLookup $genders,
    ): Response {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $filters = HREmployeeDirectoryFiltersData::from([
            'search' => $validated['search'] ?? null,
            'entityIds' => $this->integerList($validated, 'entity_ids'),
            'departmentIds' => $this->integerList($validated, 'department_ids'),
            'genderIds' => $this->integerList($validated, 'gender_ids'),
            'categoryIds' => $this->integerList($validated, 'category_ids'),
            'nationalityIds' => $this->integerList($validated, 'nationality_ids'),
            'scientificDegreeIds' => $this->integerList(
                $validated,
                'scientific_degree_ids',
            ),
            'sponsorshipIds' => $this->integerList($validated, 'sponsorship_ids'),
            'isActive' => $this->booleanValue($validated, 'is_active'),
            'employmentStartDate' => $this->dateValue($validated, 'employment_start_date'),
            'employmentEndDate' => $this->dateValue($validated, 'employment_end_date'),
        ]);

        return Inertia::render('hr/employees/index', [
            'employees' => HREmployeeDirectoryResource::collection(
                $query->run($filters)
                    ->paginate(20)
                    ->withQueryString(),
            ),
            'filters' => [
                'search' => $filters->search,
                'entityIds' => $filters->entityIds ?? [],
                'departmentIds' => $filters->departmentIds ?? [],
                'genderIds' => $filters->genderIds ?? [],
                'categoryIds' => $filters->categoryIds ?? [],
                'nationalityIds' => $filters->nationalityIds ?? [],
                'scientificDegreeIds' => $filters->scientificDegreeIds ?? [],
                'sponsorshipIds' => $filters->sponsorshipIds ?? [],
                'isActive' => $filters->isActive,
                'employmentStartDate' => $filters->employmentStartDate?->toDateString(),
                'employmentEndDate' => $filters->employmentEndDate?->toDateString(),
            ],
            'filterOptions' => [
                'entities' => IdNameResource::collection(
                    Department::query()
                        ->where('type', DepartmentTypeEnum::ENTITY->value)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                )->resolve($request),
                'departments' => IdNameResource::collection(
                    Department::query()
                        ->where(function ($departments): void {
                            $departments
                                ->whereNull('type')
                                ->orWhere('type', '!=', DepartmentTypeEnum::ENTITY->value);
                        })
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                )->resolve($request),
                'genders' => IdNameResource::collection($genders->get())->resolve($request),
                'categories' => IdNameResource::collection(
                    Category::query()
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                )->resolve($request),
                'nationalities' => IdNameResource::collection(
                    Country::query()
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                )->resolve($request),
                'scientificDegrees' => IdNameResource::collection(
                    ScientificDegree::query()
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                )->resolve($request),
                'sponsorships' => IdNameResource::collection(
                    Organization::query()
                        ->orderBy('name_en')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                )->resolve($request),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return list<int>
     */
    private function integerList(array $validated, string $key): array
    {
        $values = $validated[$key] ?? [];

        if (! is_array($values)) {
            return [];
        }

        $integers = [];

        foreach ($values as $value) {
            if (is_int($value)) {
                $integers[] = $value;

                continue;
            }

            if (is_string($value) && ctype_digit($value)) {
                $integers[] = (int) $value;
            }
        }

        return $integers;
    }

    /** @param array<string, mixed> $validated */
    private function booleanValue(array $validated, string $key): ?bool
    {
        if (! array_key_exists($key, $validated) || $validated[$key] === null) {
            return null;
        }

        return filter_var($validated[$key], FILTER_VALIDATE_BOOLEAN);
    }

    /** @param array<string, mixed> $validated */
    private function dateValue(array $validated, string $key): ?CarbonImmutable
    {
        $value = $validated[$key] ?? null;

        if (! is_string($value)) {
            return null;
        }

        return CarbonImmutable::parse($value)->startOfDay();
    }
}
