<?php

declare(strict_types=1);

use App\Actions\Employee\EmployeeOrganizationalUnitCreateAction;
use App\Actions\Employee\EmployeeOrganizationalUnitEndAction;
use App\Data\Employee\EmployeeOrganizationalUnitData;
use App\Data\Employee\EmployeeOrganizationalUnitEndData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganizationalUnit;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\User;

test('it ends only the selected organizational unit assignment', function (): void {
    $actor = User::factory()->create();
    $employee = Employee::factory()->create();
    $assignment = EmployeeOrganizationalUnit::factory()->create([
        'employee_id' => $employee->id,
        'organizational_unit_id' => OrganizationalUnit::factory()->create([
            'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
        ])->id,
        'start_date' => '2026-01-15',
        'end_date' => null,
    ]);
    $otherAssignment = EmployeeOrganizationalUnit::factory()->create([
        'employee_id' => $employee->id,
        'organizational_unit_id' => OrganizationalUnit::factory()->create([
            'type' => OrganizationalUnitTypeEnum::COLLEGE,
        ])->id,
        'start_date' => '2026-01-15',
        'end_date' => null,
    ]);

    $endedAssignment = $this->actingAs($actor)
        ->app->make(EmployeeOrganizationalUnitEndAction::class)
        ->handle($assignment, EmployeeOrganizationalUnitEndData::from([
            'end_date' => '2026-03-31',
        ]));

    expect($endedAssignment->end_date?->toDateString())->toBe('2026-03-31')
        ->and($endedAssignment->updated_by)->toBe($actor->id)
        ->and($otherAssignment->refresh()->end_date)->toBeNull()
        ->and(EmployeeOrganizationalUnit::query()->where('employee_id', $employee->id)->count())->toBe(2);
});

test('it permits a new current assignment after the earlier assignment is ended', function (): void {
    $employee = Employee::factory()->create();
    $organizationalUnit = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
    ]);
    $createAction = resolve(EmployeeOrganizationalUnitCreateAction::class);
    $firstAssignment = $createAction->handle(EmployeeOrganizationalUnitData::from([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $organizationalUnit->id,
        'start_date' => '2026-01-15',
    ]));

    resolve(EmployeeOrganizationalUnitEndAction::class)->handle(
        $firstAssignment,
        EmployeeOrganizationalUnitEndData::from(['end_date' => '2026-02-15']),
    );
    $nextAssignment = $createAction->handle(EmployeeOrganizationalUnitData::from([
        'employee_id' => $employee->id,
        'organizational_unit_id' => $organizationalUnit->id,
        'start_date' => '2026-03-01',
    ]));

    expect($firstAssignment->refresh()->end_date?->toDateString())->toBe('2026-02-15')
        ->and($nextAssignment->end_date)->toBeNull()
        ->and(EmployeeOrganizationalUnit::query()
            ->where('employee_id', $employee->id)
            ->where('organizational_unit_id', $organizationalUnit->id)
            ->count())->toBe(2);
});

test('it rejects an invalid end date and an assignment that has already ended', function (): void {
    $assignment = EmployeeOrganizationalUnit::factory()->create([
        'organizational_unit_id' => OrganizationalUnit::factory()->create([
            'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
        ])->id,
        'start_date' => '2026-02-01',
        'end_date' => null,
    ]);
    $action = resolve(EmployeeOrganizationalUnitEndAction::class);

    expectValidationError(
        fn (): EmployeeOrganizationalUnit => $action->handle(
            $assignment,
            EmployeeOrganizationalUnitEndData::from(['end_date' => '2026-01-31']),
        ),
        ['end_date'],
    );

    $action->handle($assignment, EmployeeOrganizationalUnitEndData::from(['end_date' => '2026-02-28']));

    expectValidationError(
        fn (): EmployeeOrganizationalUnit => $action->handle(
            $assignment->refresh(),
            EmployeeOrganizationalUnitEndData::from(['end_date' => '2026-03-31']),
        ),
        ['end_date'],
    );
});
