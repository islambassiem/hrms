<?php

declare(strict_types=1);

use App\Actions\HR\HREmployeeOrganizationTransferAction;
use App\Data\HR\HREmployeeOrganizationTransferData;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganization;
use App\Models\Organization\Organization;

test('an HR organization transfer closes the current sponsorship and creates a successor', function (): void {
    $employee = Employee::factory()->create();
    $previousOrganization = Organization::factory()->create();
    $nextOrganization = Organization::factory()->create();
    $currentSponsorship = EmployeeOrganization::factory()->create([
        'employee_id' => $employee->id,
        'organization_id' => $previousOrganization->id,
        'start_date' => '2025-01-10',
        'end_date' => null,
    ]);

    $successor = resolve(HREmployeeOrganizationTransferAction::class)->handle(
        $employee,
        HREmployeeOrganizationTransferData::from([
            'organization_id' => $nextOrganization->id,
            'start_date' => '2025-06-01',
        ]),
    );

    expect($successor->employee_id)->toBe($employee->id)
        ->and($successor->organization_id)->toBe($nextOrganization->id)
        ->and($successor->start_date->toDateString())->toBe('2025-06-01')
        ->and($successor->end_date)->toBeNull();

    expect($currentSponsorship->refresh()->end_date?->toDateString())->toBe('2025-05-31')
        ->and(EmployeeOrganization::query()
            ->where('employee_id', $employee->id)
            ->whereNull('end_date')
            ->count())
        ->toBe(1);
});

test('an HR organization transfer rejects the same organization and preserves the current sponsorship', function (): void {
    $employee = Employee::factory()->create();
    $organization = Organization::factory()->create();
    $currentSponsorship = EmployeeOrganization::factory()->create([
        'employee_id' => $employee->id,
        'organization_id' => $organization->id,
        'start_date' => '2025-01-10',
        'end_date' => null,
    ]);

    expectValidationError(
        fn (): EmployeeOrganization => resolve(HREmployeeOrganizationTransferAction::class)->handle(
            $employee,
            HREmployeeOrganizationTransferData::from([
                'organization_id' => $organization->id,
                'start_date' => '2025-06-01',
            ]),
        ),
        ['organization_id'],
    );

    expect($currentSponsorship->refresh()->end_date)->toBeNull()
        ->and(EmployeeOrganization::query()
            ->where('employee_id', $employee->id)
            ->count())
        ->toBe(1);
});

test('an HR organization transfer rejects an effective date before the current sponsorship start', function (): void {
    $employee = Employee::factory()->create();
    $previousOrganization = Organization::factory()->create();
    $nextOrganization = Organization::factory()->create();
    $currentSponsorship = EmployeeOrganization::factory()->create([
        'employee_id' => $employee->id,
        'organization_id' => $previousOrganization->id,
        'start_date' => '2025-06-01',
        'end_date' => null,
    ]);

    expectValidationError(
        fn (): EmployeeOrganization => resolve(HREmployeeOrganizationTransferAction::class)->handle(
            $employee,
            HREmployeeOrganizationTransferData::from([
                'organization_id' => $nextOrganization->id,
                'start_date' => '2025-05-31',
            ]),
        ),
        ['start_date'],
    );

    expect($currentSponsorship->refresh()->end_date)->toBeNull()
        ->and(EmployeeOrganization::query()
            ->where('employee_id', $employee->id)
            ->count())
        ->toBe(1);
});
