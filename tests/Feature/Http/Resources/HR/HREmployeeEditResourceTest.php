<?php

declare(strict_types=1);

use App\Enums\EmployeeRankTypeEnum;
use App\Http\Resources\HR\HREmployeeEditResource;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganization;
use App\Models\Employee\EmployeeRank;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use App\Models\Organization\Organization;

test('HR employee edit resource exposes only the profile and current sponsorship contract', function (): void {
    $employee = Employee::factory()->create([
        'employee_code' => '500123',
        'joining_date' => '2020-09-01',
        'leaving_date' => null,
    ]);
    $organization = Organization::factory()->create();
    $sponsorship = EmployeeOrganization::factory()->create([
        'employee_id' => $employee->id,
        'organization_id' => $organization->id,
        'start_date' => '2020-09-01',
        'end_date' => null,
    ]);
    $employee->setRelation('sponsorship', $sponsorship);
    $academicLookup = AcademicRank::factory()->create();
    $administrativeLookup = AdministrativeRank::factory()->create();
    $academicRank = EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC,
        'academic_rank_id' => $academicLookup->id,
        'administrative_rank_id' => null,
        'start_date' => '2021-01-01',
        'end_date' => null,
    ]);
    $administrativeRank = EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ADMINISTRATIVE,
        'academic_rank_id' => null,
        'administrative_rank_id' => $administrativeLookup->id,
        'start_date' => '2022-01-01',
        'end_date' => null,
    ]);
    $academicRank->setRelation('academicRank', $academicLookup);
    $administrativeRank->setRelation('administrativeRank', $administrativeLookup);
    $employee->setRelation('latestCurrentAcademicRank', $academicRank);
    $employee->setRelation('latestCurrentAdministrativeRank', $administrativeRank);

    $resource = HREmployeeEditResource::make($employee)->resolve();

    expect($resource['id'])->toBe($employee->id)
        ->and($resource['profile']['employeeCode'])->toBe('500123')
        ->and($resource['profile']['joiningDate'])->toBe('2020-09-01')
        ->and($resource['profile']['leavingDate'])->toBeNull()
        ->and($resource['profile']['isActive'])->toBe((bool) $employee->is_active)
        ->and($resource['sponsorship'])->toBe([
            'organizationId' => $organization->id,
            'startDate' => '2020-09-01',
        ])
        ->and($resource['academicRank'])->toBe([
            'id' => $academicLookup->id,
            'name' => $academicLookup->name,
            'startDate' => '2021-01-01',
        ])
        ->and($resource['administrativeRank'])->toBe([
            'id' => $administrativeLookup->id,
            'name' => $administrativeLookup->name,
            'startDate' => '2022-01-01',
        ]);
});
