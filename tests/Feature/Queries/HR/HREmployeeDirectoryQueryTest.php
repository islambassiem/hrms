<?php

declare(strict_types=1);

use App\Data\HR\HREmployeeDirectoryFiltersData;
use App\Enums\IdentityTypeEnum;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Employee\EmployeeOrganization;
use App\Models\Lookup\Category;
use App\Models\Lookup\Country;
use App\Models\Lookup\Gender;
use App\Models\Lookup\IdentityType;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Lookup\ScientificDegree;
use App\Models\Organization\Organization;
use App\Models\Qualifications\Qualification;
use App\Queries\HR\HREmployeeDirectoryQuery;
use Carbon\CarbonImmutable;

test('HR directory query applies direct Employee filters and eager loads directory relations', function (): void {
    $entity = Organization::factory()->create();
    $department = OrganizationalUnit::factory()->create([
        'organization_id' => $entity->id,
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $gender = Gender::factory()->create();
    $category = Category::factory()->create();
    $nationality = Country::factory()->create(['is_active' => true]);
    $scientificDegree = ScientificDegree::factory()->create();
    $sponsorship = Organization::factory()->create();
    $employee = Employee::factory()->create([
        'category_id' => $category->id,
        'department_id' => $department->id,
        'employee_code' => 'HR-0001',
        'first_name_en' => 'Amal',
        'gender_id' => $gender->id,
        'is_active' => true,
        'joining_date' => '2020-01-01',
        'last_name_en' => 'Directory',
        'leaving_date' => null,
        'middle_name_en' => null,
        'nationality_id' => $nationality->id,
        'phone' => '5550001',
        'third_name_en' => null,
    ]);
    $employee->user()->update(['email' => 'amal.directory@college.test']);
    Qualification::factory()->create([
        'employee_id' => $employee->id,
        'scientific_degree_id' => $scientificDegree->id,
    ]);
    EmployeeOrganization::factory()->create([
        'employee_id' => $employee->id,
        'organization_id' => $sponsorship->id,
        'end_date' => null,
    ]);
    Employee::factory()->create([
        'category_id' => $category->id,
        'department_id' => $entity->id,
        'gender_id' => $gender->id,
        'is_active' => false,
        'nationality_id' => $nationality->id,
    ]);
    Employee::factory()->create(['is_active' => true]);

    $employees = resolve(HREmployeeDirectoryQuery::class)
        ->run(new HREmployeeDirectoryFiltersData(
            search: 'amal.directory@college.test',
            entityIds: [$entity->id],
            genderIds: [$gender->id],
            categoryIds: [$category->id],
            nationalityIds: [$nationality->id],
            scientificDegreeIds: [$scientificDegree->id],
            sponsorshipIds: [$sponsorship->id],
            isActive: true,
            employmentStartDate: CarbonImmutable::parse('2024-01-01'),
            employmentEndDate: CarbonImmutable::parse('2024-12-31'),
        ))
        ->get();

    expect($employees->modelKeys())->toBe([$employee->id]);

    $result = $employees->first();

    expect($result)->not->toBeNull()
        ->and($result->relationLoaded('department'))->toBeTrue()
        ->and($result->relationLoaded('gender'))->toBeTrue()
        ->and($result->relationLoaded('iqama'))->toBeTrue()
        ->and($result->relationLoaded('user'))->toBeTrue()
        ->and($result->user?->email)->toBe('amal.directory@college.test');
});

test('HR directory query searches only canonical Iqama identity numbers', function (): void {
    $iqamaType = IdentityType::factory()->create([
        'id' => IdentityTypeEnum::IQAMA->value,
    ]);
    $passportType = IdentityType::factory()->create([
        'id' => IdentityTypeEnum::PASSPORT->value,
    ]);
    $employee = Employee::factory()->create(['employee_code' => 'HR-1001']);
    EmployeeIdentity::factory()->create([
        'employee_id' => $employee->id,
        'identity_number' => 'IQAMA-12345',
        'identity_type_id' => $iqamaType->id,
    ]);
    $passportEmployee = Employee::factory()->create(['employee_code' => 'HR-1002']);
    EmployeeIdentity::factory()->create([
        'employee_id' => $passportEmployee->id,
        'identity_number' => 'PASSPORT-12345',
        'identity_type_id' => $passportType->id,
    ]);

    $employees = resolve(HREmployeeDirectoryQuery::class)
        ->run(new HREmployeeDirectoryFiltersData(search: 'IQAMA-12345'))
        ->get();

    expect($employees->modelKeys())->toBe([$employee->id])
        ->and($employees->first()?->iqama?->identity_number)
        ->toBe('IQAMA-12345');

    $passportSearch = resolve(HREmployeeDirectoryQuery::class)
        ->run(new HREmployeeDirectoryFiltersData(search: 'PASSPORT-12345'))
        ->get();

    expect($passportSearch)->toBeEmpty();
});

test('HR directory query filters Sponsorship through only the current organization record', function (): void {
    $sponsorship = Organization::factory()->create();
    $currentEmployee = Employee::factory()->create(['employee_code' => 'HR-2001']);
    $formerEmployee = Employee::factory()->create(['employee_code' => 'HR-2002']);
    EmployeeOrganization::factory()->create([
        'employee_id' => $currentEmployee->id,
        'organization_id' => $sponsorship->id,
        'end_date' => null,
    ]);
    EmployeeOrganization::factory()->create([
        'employee_id' => $formerEmployee->id,
        'organization_id' => $sponsorship->id,
        'end_date' => '2025-12-31',
    ]);

    $employees = resolve(HREmployeeDirectoryQuery::class)
        ->run(new HREmployeeDirectoryFiltersData(
            sponsorshipIds: [$sponsorship->id],
        ))
        ->get();

    expect($employees->modelKeys())->toBe([$currentEmployee->id]);
});

test('HR directory query treats Entity and Department selections as one direct department scope', function (): void {
    $entity = Organization::factory()->create();
    $department = OrganizationalUnit::factory()->create([
        'organization_id' => $entity->id,
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $entityEmployee = Employee::factory()->create([
        'department_id' => $entity->id,
        'employee_code' => 'HR-0001',
    ]);
    $departmentEmployee = Employee::factory()->create([
        'department_id' => $department->id,
        'employee_code' => 'HR-0002',
    ]);
    Employee::factory()->create(['employee_code' => 'HR-0003']);

    $employees = resolve(HREmployeeDirectoryQuery::class)
        ->run(new HREmployeeDirectoryFiltersData(
            entityIds: [$entity->id],
            departmentIds: [$department->id],
        ))
        ->get();

    expect($employees->modelKeys())->toBe([
        $entityEmployee->id,
        $departmentEmployee->id,
    ]);
});

test('HR directory query uses employment overlap semantics and stable employee-code ordering', function (): void {
    $overlappingEmployee = Employee::factory()->create([
        'employee_code' => 'HR-0002',
        'joining_date' => '2020-01-01',
        'leaving_date' => null,
    ]);
    Employee::factory()->create([
        'employee_code' => 'HR-0001',
        'joining_date' => '2025-01-01',
        'leaving_date' => null,
    ]);
    $endedEmployee = Employee::factory()->create([
        'employee_code' => 'HR-0003',
        'joining_date' => '2018-01-01',
        'leaving_date' => '2023-06-30',
    ]);

    $employees = resolve(HREmployeeDirectoryQuery::class)
        ->run(new HREmployeeDirectoryFiltersData(
            employmentStartDate: CarbonImmutable::parse('2023-06-01'),
            employmentEndDate: CarbonImmutable::parse('2024-12-31'),
        ))
        ->get();

    expect($employees->modelKeys())->toBe([
        $overlappingEmployee->id,
        $endedEmployee->id,
    ]);
});
