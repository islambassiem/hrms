<?php

declare(strict_types=1);

use App\Data\HR\HRDashboardFiltersData;
use App\Enums\FamilyVisitStatusEnum;
use App\Enums\LetterStatusEnum;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\VisaStatusEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Gender;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Organization\Organization;
use App\Models\Request\FamilyVisit;
use App\Models\Request\Letter;
use App\Models\Request\Visa;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Queries\HR\HRDashboardQuery;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

test('the HR dashboard query returns Entity Departments in display order', function (): void {
    $laterEntity = Organization::factory()->create([
        'sort_order' => 20,
    ]);
    $firstEntity = Organization::factory()->create([
        'sort_order' => 10,
    ]);
    OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::COLLEGE->value,
        'sort_order' => 1,
    ]);

    $dashboard = resolve(HRDashboardQuery::class)->run(
        new HRDashboardFiltersData(entityId: $laterEntity->id),
        CarbonImmutable::parse('2026-11-18 12:00:00'),
    );

    expect($dashboard->selectedEntityId)->toBe($laterEntity->id)
        ->and($dashboard->entities->modelKeys())
        ->toBe([$firstEntity->id, $laterEntity->id]);
});

test('the HR dashboard metrics are isolated to the selected Entity and current week', function (): void {
    $now = CarbonImmutable::parse('2026-11-18 12:00:00');
    $currentWeekRequestTime = $now->subDay();
    $previousWeekRequestTime = $now
        ->startOfWeek(CarbonInterface::MONDAY)
        ->subSecond();
    $entityA = Organization::factory()->create();
    $entityB = Organization::factory()->create();
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $departmentB = OrganizationalUnit::factory()->create([
        'organization_id' => $entityB->id,
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    Gender::factory()->create([
        'id' => Gender::MALE,
        'name_en' => 'Male',
        'name_ar' => 'ذكر',
    ]);
    Gender::factory()->create([
        'id' => Gender::FEMALE,
        'name_en' => 'Female',
        'name_ar' => 'أنثى',
    ]);

    $maleEmployeeAtEntityA = Employee::factory()->create([
        'department_id' => $entityA->id,
        'gender_id' => Gender::MALE,
        'is_active' => true,
    ]);
    $femaleEmployeeAtEntityA = Employee::factory()->create([
        'department_id' => $entityA->id,
        'gender_id' => Gender::FEMALE,
        'is_active' => true,
    ]);
    $femaleEmployeeAtEntityB = Employee::factory()->create([
        'department_id' => $entityB->id,
        'gender_id' => Gender::FEMALE,
        'is_active' => true,
    ]);
    $inactiveEmployeeAtEntityA = Employee::factory()->create([
        'department_id' => $entityA->id,
        'gender_id' => Gender::MALE,
        'is_active' => false,
    ]);
    $employeeOutsideEntityScope = Employee::factory()->create([
        'department_id' => $department->id,
        'gender_id' => Gender::MALE,
        'is_active' => true,
    ]);

    LeaveRequest::factory()->create([
        'employee_id' => $maleEmployeeAtEntityA->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'created_at' => $currentWeekRequestTime,
        'updated_at' => $currentWeekRequestTime,
    ]);
    ShortLeaveRequest::factory()->create([
        'employee_id' => $maleEmployeeAtEntityA->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'created_at' => $currentWeekRequestTime,
        'updated_at' => $currentWeekRequestTime,
    ]);
    Letter::factory()->create([
        'employee_id' => $femaleEmployeeAtEntityA->id,
        'status' => LetterStatusEnum::PENDING,
        'created_at' => $currentWeekRequestTime,
        'updated_at' => $currentWeekRequestTime,
    ]);
    FamilyVisit::factory()->create([
        'employee_id' => $femaleEmployeeAtEntityA->id,
        'status' => FamilyVisitStatusEnum::PENDING,
        'created_at' => $currentWeekRequestTime,
        'updated_at' => $currentWeekRequestTime,
    ]);
    Visa::factory()->create([
        'employee_id' => $femaleEmployeeAtEntityA->id,
        'status' => VisaStatusEnum::PENDING,
        'created_at' => $currentWeekRequestTime,
        'updated_at' => $currentWeekRequestTime,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $femaleEmployeeAtEntityB->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'created_at' => $currentWeekRequestTime,
        'updated_at' => $currentWeekRequestTime,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $inactiveEmployeeAtEntityA->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'created_at' => $currentWeekRequestTime,
        'updated_at' => $currentWeekRequestTime,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $employeeOutsideEntityScope->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'created_at' => $currentWeekRequestTime,
        'updated_at' => $currentWeekRequestTime,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $maleEmployeeAtEntityA->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'start_date' => $now->subDay()->toDateString(),
        'end_date' => $now->addDay()->toDateString(),
        'created_at' => $previousWeekRequestTime,
        'updated_at' => $previousWeekRequestTime,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $femaleEmployeeAtEntityB->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'start_date' => $now->subDay()->toDateString(),
        'end_date' => $now->addDay()->toDateString(),
        'created_at' => $previousWeekRequestTime,
        'updated_at' => $previousWeekRequestTime,
    ]);
    Letter::factory()->create([
        'employee_id' => $femaleEmployeeAtEntityA->id,
        'status' => LetterStatusEnum::DONE,
        'created_at' => $previousWeekRequestTime,
        'updated_at' => $previousWeekRequestTime,
    ]);

    $query = resolve(HRDashboardQuery::class);
    $groupDashboard = $query->run(new HRDashboardFiltersData, $now);
    $entityDashboard = $query->run(
        new HRDashboardFiltersData(entityId: $entityA->id),
        $now,
    );

    expect($groupDashboard->metrics->totalActiveEmployees)->toBe(4)
        ->and($groupDashboard->metrics->maleActiveEmployees)->toBe(2)
        ->and($groupDashboard->metrics->femaleActiveEmployees)->toBe(2)
        ->and($groupDashboard->metrics->pendingRequests)->toBe(7)
        ->and($groupDashboard->metrics->employeesAwayToday)->toBe(2)
        ->and($groupDashboard->metrics->newRequests)->toBe(7)
        ->and($entityDashboard->metrics->totalActiveEmployees)->toBe(3)
        ->and($entityDashboard->metrics->maleActiveEmployees)->toBe(2)
        ->and($entityDashboard->metrics->femaleActiveEmployees)->toBe(1)
        ->and($entityDashboard->metrics->pendingRequests)->toBe(6)
        ->and($entityDashboard->metrics->employeesAwayToday)->toBe(1)
        ->and($entityDashboard->metrics->newRequests)->toBe(6);
})->skip();
