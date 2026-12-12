<?php

declare(strict_types=1);

use App\Data\HR\HRShortLeaveRequestFiltersData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\Gender;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Lookup\ShortLeaveType;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Queries\HR\HRShortLeaveRequestQuery;

test('it filters Short Leave requests across employees by the supported HR criteria', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $otherDepartment = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $gender = Gender::factory()->create();
    $otherGender = Gender::factory()->create();
    $shortLeaveType = ShortLeaveType::factory()->create();
    $otherShortLeaveType = ShortLeaveType::factory()->create();
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'gender_id' => $gender->id,
    ]);
    $otherEmployee = Employee::factory()->create([
        'department_id' => $otherDepartment->id,
        'gender_id' => $otherGender->id,
    ]);
    $matchingShortLeave = ShortLeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'short_leave_type_id' => $shortLeaveType->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'short_leave_date' => '2026-12-10',
    ]);
    $otherShortLeave = ShortLeaveRequest::factory()->create([
        'employee_id' => $otherEmployee->id,
        'short_leave_type_id' => $otherShortLeaveType->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'short_leave_date' => '2026-12-20',
    ]);

    $shortLeaveIds = resolve(HRShortLeaveRequestQuery::class)
        ->run(HRShortLeaveRequestFiltersData::from([
            'employeeId' => $employee->id,
            'departmentId' => $department->id,
            'genderId' => $gender->id,
            'shortLeaveTypeId' => $shortLeaveType->id,
            'status' => WorkflowActionEnum::PENDING->value,
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-15',
        ]))
        ->pluck('id')
        ->all();

    expect($shortLeaveIds)
        ->toContain($matchingShortLeave->id)
        ->not->toContain($otherShortLeave->id);
});

test('it filters Short Leave dates inclusively within the selected period', function (): void {
    $atStart = ShortLeaveRequest::factory()->create(['short_leave_date' => '2026-12-05']);
    $withinRange = ShortLeaveRequest::factory()->create(['short_leave_date' => '2026-12-07']);
    $atEnd = ShortLeaveRequest::factory()->create(['short_leave_date' => '2026-12-10']);
    $outsideRange = ShortLeaveRequest::factory()->create(['short_leave_date' => '2026-12-11']);

    $shortLeaveIds = resolve(HRShortLeaveRequestQuery::class)
        ->run(HRShortLeaveRequestFiltersData::from([
            'startDate' => '2026-12-05',
            'endDate' => '2026-12-10',
        ]))
        ->pluck('id')
        ->all();

    expect($shortLeaveIds)
        ->toContain($atStart->id, $withinRange->id, $atEnd->id)
        ->not->toContain($outsideRange->id);
});
