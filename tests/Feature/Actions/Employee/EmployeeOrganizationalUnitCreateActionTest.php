<?php

declare(strict_types=1);

use App\Actions\Employee\EmployeeOrganizationalUnitCreateAction;
use App\Data\Employee\EmployeeOrganizationalUnitData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganizationalUnit;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\User;

test('it creates a supplementary organizational unit assignment without changing the primary department', function (): void {
    $actor = User::factory()->create();
    $primaryDepartment = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
    ]);
    $employee = Employee::factory()->create([
        'department_id' => $primaryDepartment->id,
    ]);
    $college = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::COLLEGE,
    ]);

    $assignment = $this->actingAs($actor)
        ->app->make(EmployeeOrganizationalUnitCreateAction::class)
        ->handle(EmployeeOrganizationalUnitData::from([
            'employee_id' => $employee->id,
            'organizational_unit_id' => $college->id,
            'start_date' => '2026-01-15',
        ]));

    expect($assignment)
        ->toBeInstanceOf(EmployeeOrganizationalUnit::class)
        ->employee_id->toBe($employee->id)
        ->organizational_unit_id->toBe($college->id)
        ->start_date->toDateString()->toBe('2026-01-15')
        ->end_date->toBeNull()
        ->created_by->toBe($actor->id)
        ->updated_by->toBe($actor->id)
        ->and($employee->refresh()->department_id)->toBe($primaryDepartment->id)
        ->and($employee->organizationalUnitAssignments()->sole()->is($assignment))->toBeTrue();
});

test('it permits concurrent assignments to distinct organizational units', function (): void {
    $employee = Employee::factory()->create();
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
    ]);
    $college = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::COLLEGE,
    ]);
    $action = resolve(EmployeeOrganizationalUnitCreateAction::class);

    $action->handle(EmployeeOrganizationalUnitData::from([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $department->id,
        'start_date' => '2026-01-15',
    ]));
    $action->handle(EmployeeOrganizationalUnitData::from([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $college->id,
        'start_date' => '2026-01-15',
    ]));

    expect(EmployeeOrganizationalUnit::query()
        ->where('employee_id', $employee->id)
        ->whereNull('end_date')
        ->count())->toBe(2);
});

test('it rejects a duplicate current assignment to the same organizational unit', function (): void {
    $employee = Employee::factory()->create();
    $organizationalUnit = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
    ]);
    $data = EmployeeOrganizationalUnitData::from([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $organizationalUnit->id,
        'start_date' => '2026-01-15',
    ]);
    $action = resolve(EmployeeOrganizationalUnitCreateAction::class);

    $action->handle($data);

    expectValidationError(
        fn (): EmployeeOrganizationalUnit => $action->handle($data),
        ['organizational_unit_id'],
    );

    expect(EmployeeOrganizationalUnit::query()->count())->toBe(1);
});

test('it rejects a non organizational-unit enum type and invalid date range', function (): void {
    $employee = Employee::factory()->create();
    $untypedUnit = OrganizationalUnit::factory()->create(['type' => null]);
    $action = resolve(EmployeeOrganizationalUnitCreateAction::class);

    expectValidationError(
        fn (): EmployeeOrganizationalUnit => $action->handle(EmployeeOrganizationalUnitData::from([
            'employee_id' => $employee->id,
            'organizational_unit_id' => $untypedUnit->id,
            'start_date' => '2026-02-01',
        ])),
        ['organizational_unit_id'],
    );
    expectValidationError(
        fn (): EmployeeOrganizationalUnit => $action->handle(EmployeeOrganizationalUnitData::from([
            'employee_id' => $employee->id,
            'organizational_unit_id' => OrganizationalUnit::factory()->create([
                'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
            ])->id,
            'start_date' => '2026-02-01',
            'end_date' => '2026-01-31',
        ])),
        ['end_date'],
    );

    expect(EmployeeOrganizationalUnit::query()->count())->toBe(0);
});

test('it rejects nonexistent employees and organizational units', function (): void {
    $employee = Employee::factory()->create();
    $organizationalUnit = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
    ]);
    $action = resolve(EmployeeOrganizationalUnitCreateAction::class);

    expectValidationError(
        fn (): EmployeeOrganizationalUnit => $action->handle(EmployeeOrganizationalUnitData::from([
            'employee_id' => $employee->id + 100000,
            'organizational_unit_id' => $organizationalUnit->id,
            'start_date' => '2026-02-01',
        ])),
        ['employee_id'],
    );
    expectValidationError(
        fn (): EmployeeOrganizationalUnit => $action->handle(EmployeeOrganizationalUnitData::from([
            'employee_id' => $employee->id,
            'organizational_unit_id' => $organizationalUnit->id + 100000,
            'start_date' => '2026-02-01',
        ])),
        ['organizational_unit_id'],
    );

    expect(EmployeeOrganizationalUnit::query()->count())->toBe(0);
});
