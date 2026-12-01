<?php

declare(strict_types=1);

use App\Data\HR\HRDashboardFiltersData;
use App\Enums\DepartmentTypeEnum;
use App\Enums\FamilyVisitStatusEnum;
use App\Enums\LetterStatusEnum;
use App\Enums\VisaStatusEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Department;
use App\Models\Request\FamilyVisit;
use App\Models\Request\Letter;
use App\Models\Request\Visa;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Queries\HR\HRDashboardActionCenterQuery;
use Carbon\CarbonImmutable;

test('the HR Action Center combines only selected Entity pending requests newest first', function (): void {
    $now = CarbonImmutable::parse('2026-11-20 12:00:00');
    $entityA = Department::factory()->create([
        'type' => DepartmentTypeEnum::ENTITY->value,
        'name_en' => 'Entity A',
        'name_ar' => 'الكيان أ',
    ]);
    $entityB = Department::factory()->create([
        'type' => DepartmentTypeEnum::ENTITY->value,
        'name_en' => 'Entity B',
        'name_ar' => 'الكيان ب',
    ]);
    $department = Department::factory()->create([
        'type' => DepartmentTypeEnum::DEPARTMENT->value,
    ]);
    $employeeAtEntityA = Employee::factory()->create([
        'department_id' => $entityA->id,
        'is_active' => true,
        'first_name_en' => 'Alex',
        'middle_name_en' => null,
        'third_name_en' => null,
        'last_name_en' => 'Entity',
    ]);
    $employeeAtEntityB = Employee::factory()->create([
        'department_id' => $entityB->id,
        'is_active' => true,
    ]);
    $inactiveEmployee = Employee::factory()->create([
        'department_id' => $entityA->id,
        'is_active' => false,
    ]);
    $employeeOutsideEntityScope = Employee::factory()->create([
        'department_id' => $department->id,
        'is_active' => true,
    ]);

    $leave = LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'created_at' => $now->subHour(),
        'updated_at' => $now->subHour(),
    ]);
    $shortLeave = ShortLeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'created_at' => $now->subHours(2),
        'updated_at' => $now->subHours(2),
    ]);
    $letter = Letter::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => LetterStatusEnum::PENDING,
        'created_at' => $now->subHours(3),
        'updated_at' => $now->subHours(3),
    ]);
    $familyVisit = FamilyVisit::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => FamilyVisitStatusEnum::PENDING,
        'created_at' => $now->subHours(48)->subSecond(),
        'updated_at' => $now->subHours(48)->subSecond(),
    ]);
    $visa = Visa::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => VisaStatusEnum::PENDING,
        'created_at' => $now->subHours(48),
        'updated_at' => $now->subHours(48),
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityB->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $inactiveEmployee->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $employeeOutsideEntityScope->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => WorkflowActionEnum::APPROVED->value,
    ]);

    $actionCenter = resolve(HRDashboardActionCenterQuery::class)->run(
        new HRDashboardFiltersData(entityId: $entityA->id),
        $now,
    );

    expect($actionCenter->requests)->toHaveCount(5)
        ->and(array_column($actionCenter->requests, 'requestType'))
        ->toBe(['leave', 'shortLeave', 'letter', 'visa', 'familyVisit'])
        ->and(array_column($actionCenter->requests, 'id'))
        ->toBe([$leave->id, $shortLeave->id, $letter->id, $visa->id, $familyVisit->id])
        ->and($actionCenter->requests[0]->employeeName)->toBe($employeeAtEntityA->name)
        ->and($actionCenter->requests[0]->companyName)->toBe('Entity A')
        ->and($actionCenter->requests[3]->isOlderThan48Hours)->toBeFalse()
        ->and($actionCenter->requests[4]->isOlderThan48Hours)->toBeTrue();
});
