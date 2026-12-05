<?php

declare(strict_types=1);

use App\Http\Resources\HR\HREmployeeEditResource;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganization;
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

    $resource = HREmployeeEditResource::make($employee)->resolve();

    expect($resource['id'])->toBe($employee->id)
        ->and($resource['profile']['employeeCode'])->toBe('500123')
        ->and($resource['profile']['joiningDate'])->toBe('2020-09-01')
        ->and($resource['profile']['leavingDate'])->toBeNull()
        ->and($resource['profile']['isActive'])->toBe((bool) $employee->is_active)
        ->and($resource['sponsorship'])->toBe([
            'organizationId' => $organization->id,
            'startDate' => '2020-09-01',
        ]);
});
