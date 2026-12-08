<?php

declare(strict_types=1);

use App\Enums\OrganizationalUnitTypeEnum;
use App\Http\Resources\HR\HRLeaveRequestResource;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Gender;
use App\Models\Lookup\LeaveType;
use App\Models\Lookup\OrganizationalUnit;

test('HR leave request resource exposes the list-safe Leave details', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'name_en' => 'Human Resources',
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $gender = Gender::factory()->create(['name_en' => 'Female']);
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'employee_code' => 'HR-1200',
        'first_name_en' => 'Amina',
        'last_name_en' => 'Ali',
        'middle_name_en' => null,
        'third_name_en' => null,
        'gender_id' => $gender->id,
    ]);
    $leaveType = LeaveType::factory()->create(['name_en' => 'Annual Leave']);
    $leave = LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-10',
        'end_date' => '2026-12-12',
        'no_of_days' => 3,
    ]);
    $leave->load(['employee.department', 'employee.gender', 'leaveType']);

    $resource = HRLeaveRequestResource::make($leave)->resolve();

    expect($resource)->toMatchArray([
        'id' => $leave->id,
        'employee' => [
            'id' => $employee->id,
            'name' => 'Amina Ali',
            'employeeCode' => 'HR-1200',
            'department' => 'Human Resources',
            'gender' => 'Female',
        ],
        'leaveType' => [
            'id' => $leaveType->id,
            'label' => 'Annual Leave',
            'description' => null,
        ],
        'startDate' => '2026-12-10',
        'endDate' => '2026-12-12',
        'durationDays' => 3,
        'attachments' => [],
        'workflowActions' => [],
        'canDecide' => false,
    ]);
});
