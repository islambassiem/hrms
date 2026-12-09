<?php

declare(strict_types=1);

use App\Data\HR\HRLeaveRequestFiltersData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Gender;
use App\Models\Lookup\LeaveType;
use App\Models\Lookup\OrganizationalUnit;
use App\Queries\HR\HRLeaveRequestQuery;

test('it filters leave requests across employees by the supported HR criteria', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $otherDepartment = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $gender = Gender::factory()->create();
    $otherGender = Gender::factory()->create();
    $leaveType = LeaveType::factory()->create();
    $otherLeaveType = LeaveType::factory()->create();
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'gender_id' => $gender->id,
    ]);
    $otherEmployee = Employee::factory()->create([
        'department_id' => $otherDepartment->id,
        'gender_id' => $otherGender->id,
    ]);
    $matchingLeave = LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-12',
    ]);
    $otherLeave = LeaveRequest::factory()->create([
        'employee_id' => $otherEmployee->id,
        'leave_type_id' => $otherLeaveType->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'start_date' => '2026-12-20',
        'end_date' => '2026-12-22',
    ]);

    $leaveIds = resolve(HRLeaveRequestQuery::class)
        ->run(HRLeaveRequestFiltersData::from([
            'employeeId' => $employee->id,
            'departmentId' => $department->id,
            'genderId' => $gender->id,
            'leaveTypeId' => $leaveType->id,
            'status' => WorkflowActionEnum::PENDING->value,
            'startDate' => '2026-12-01',
            'endDate' => '2026-12-15',
        ]))
        ->pluck('id')
        ->all();

    expect($leaveIds)
        ->toContain($matchingLeave->id)
        ->not->toContain($otherLeave->id);
});

test('it returns leave requests in reverse chronological order', function (): void {
    $older = LeaveRequest::factory()->create(['created_at' => now()->subDay()]);
    $newer = LeaveRequest::factory()->create(['created_at' => now()]);

    $leaveIds = resolve(HRLeaveRequestQuery::class)
        ->run(HRLeaveRequestFiltersData::from([]))
        ->pluck('id')
        ->all();

    expect(array_search($newer->id, $leaveIds, true))
        ->toBeLessThan(array_search($older->id, $leaveIds, true));
});

test('it includes Leave requests whose Leave periods overlap the selected dates', function (): void {
    $overlapsStart = LeaveRequest::factory()->create([
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-10',
    ]);
    $withinRange = LeaveRequest::factory()->create([
        'start_date' => '2026-12-06',
        'end_date' => '2026-12-08',
    ]);
    $overlapsEnd = LeaveRequest::factory()->create([
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-20',
    ]);
    $outsideRange = LeaveRequest::factory()->create([
        'start_date' => '2026-12-21',
        'end_date' => '2026-12-22',
    ]);

    $leaveIds = resolve(HRLeaveRequestQuery::class)
        ->run(HRLeaveRequestFiltersData::from([
            'startDate' => '2026-12-05',
            'endDate' => '2026-12-10',
        ]))
        ->pluck('id')
        ->all();

    expect($leaveIds)
        ->toContain($overlapsStart->id, $withinRange->id, $overlapsEnd->id)
        ->not->toContain($outsideRange->id);
});
