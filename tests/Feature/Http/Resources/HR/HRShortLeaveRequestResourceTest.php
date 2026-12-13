<?php

declare(strict_types=1);

use App\Enums\OrganizationalUnitTypeEnum;
use App\Http\Resources\HR\HRShortLeaveRequestResource;
use App\Models\Employee\Employee;
use App\Models\Lookup\Gender;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Lookup\ShortLeaveType;
use App\Models\ShortLeave\ShortLeaveRequest;

test('HR Short Leave resource exposes list-safe request details', function (): void {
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
    $shortLeaveType = ShortLeaveType::factory()->create(['name_en' => 'Medical appointment']);
    $shortLeave = ShortLeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'short_leave_type_id' => $shortLeaveType->id,
        'short_leave_date' => '2026-12-10',
        'short_leave_from' => '09:00:00',
        'short_leave_to' => '11:00:00',
    ]);
    $shortLeave->load(['employee.department', 'employee.gender', 'shortLeaveType']);

    $resource = HRShortLeaveRequestResource::make($shortLeave)->resolve();

    expect($resource)->toMatchArray([
        'id' => $shortLeave->id,
        'employee' => [
            'id' => $employee->id,
            'name' => 'Amina Ali',
            'employeeCode' => 'HR-1200',
            'department' => 'Human Resources',
            'gender' => 'Female',
        ],
        'shortLeaveType' => [
            'id' => $shortLeaveType->id,
            'name' => 'Medical appointment',
            'description' => null,
        ],
        'shortLeaveDate' => '2026-12-10',
        'shortLeaveFrom' => '09:00',
        'shortLeaveTo' => '11:00',
        'attachments' => [],
        'workflowActions' => [],
        'canDecide' => false,
    ]);
});
