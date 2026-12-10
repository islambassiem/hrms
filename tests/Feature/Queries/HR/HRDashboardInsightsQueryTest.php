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
use App\Models\Lookup\LeaveType;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Organization\Organization;
use App\Models\Qualifications\Qualification;
use App\Models\Request\FamilyVisit;
use App\Models\Request\Letter;
use App\Models\Request\Visa;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Queries\HR\HRDashboardInsightsQuery;
use Carbon\CarbonImmutable;

test('the HR dashboard insights include only scoped upcoming Leaves and recent qualification updates', function (): void {
    $now = CarbonImmutable::parse('2026-11-20 12:00:00');
    $entityA = Organization::factory()->create();
    $departmentA = OrganizationalUnit::factory()->create([
        'organization_id' => $entityA->id,
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $entityB = Organization::factory()->create();
    $departmentB = OrganizationalUnit::factory()->create([
        'organization_id' => $entityB->id,
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $leaveType = LeaveType::factory()->create([
        'name_en' => 'Annual Leave',
        'name_ar' => 'إجازة سنوية',
    ]);
    $employeeAtEntityA = Employee::factory()->create([
        'department_id' => $departmentA->id,
        'is_active' => true,
        'first_name_en' => 'Amina',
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

    $todayLeave = LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'leave_type_id' => $leaveType->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'start_date' => $now->toDateString(),
        'end_date' => $now->addDay()->toDateString(),
    ]);
    $seventhDayLeave = LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'leave_type_id' => $leaveType->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'start_date' => $now->addDays(7)->toDateString(),
        'end_date' => $now->addDays(8)->toDateString(),
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'leave_type_id' => $leaveType->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'start_date' => $now->addDays(8)->toDateString(),
        'end_date' => $now->addDays(9)->toDateString(),
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'leave_type_id' => $leaveType->id,
        'status' => WorkflowActionEnum::PENDING->value,
        'start_date' => $now->addDay()->toDateString(),
        'end_date' => $now->addDays(2)->toDateString(),
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityB->id,
        'leave_type_id' => $leaveType->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'start_date' => $now->addDay()->toDateString(),
        'end_date' => $now->addDays(2)->toDateString(),
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $inactiveEmployee->id,
        'leave_type_id' => $leaveType->id,
        'status' => WorkflowActionEnum::APPROVED->value,
        'start_date' => $now->addDay()->toDateString(),
        'end_date' => $now->addDays(2)->toDateString(),
    ]);

    $olderQualification = Qualification::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'updated_at' => $now->subDay(),
    ]);
    $latestQualification = Qualification::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'updated_at' => $now,
    ]);
    Qualification::factory()->create([
        'employee_id' => $employeeAtEntityB->id,
        'updated_at' => $now->addMinute(),
    ]);
    Qualification::factory()->create([
        'employee_id' => $inactiveEmployee->id,
        'updated_at' => $now->addMinutes(2),
    ]);

    $insights = resolve(HRDashboardInsightsQuery::class)->run(
        new HRDashboardFiltersData(entityId: $entityA->id),
        $now,
    );

    expect($insights->isGroupScope)->toBeFalse()
        ->and(array_column($insights->upcomingLeaves, 'id'))
        ->toBe([$todayLeave->id, $seventhDayLeave->id])
        ->and($insights->upcomingLeaves[0]->employeeName)
        ->toBe($employeeAtEntityA->name)
        ->and($insights->upcomingLeaves[0]->companyName)
        ->toBe($departmentA->name)
        ->and($insights->upcomingLeaves[0]->leaveType)
        ->toBe('Annual Leave')
        ->and(array_column($insights->recentQualifications, 'id'))
        ->toBe([$latestQualification->id, $olderQualification->id]);
})->skip();

test('the HR dashboard insight counts use terminal statuses and preserve Entity scope', function (): void {
    $now = CarbonImmutable::parse('2026-11-20 12:00:00');
    $entityA = Organization::factory()->create([
        'sort_order' => 10,
        'name_en' => 'Entity A',
    ]);
    $departmentA = OrganizationalUnit::factory()->create([
        'organization_id' => $entityA->id,
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $entityB = Organization::factory()->create([
        'sort_order' => 20,
        'name_en' => 'Entity B',
    ]);
    $departmentB = OrganizationalUnit::factory()->create([
        'organization_id' => $entityB->id,
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $employeeAtEntityA = Employee::factory()->create([
        'department_id' => $departmentA->id,
        'is_active' => true,
    ]);
    $employeeAtEntityB = Employee::factory()->create([
        'department_id' => $departmentB->id,
        'is_active' => true,
    ]);

    LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    foreach ([
        WorkflowActionEnum::APPROVED,
        WorkflowActionEnum::REJECTED,
        WorkflowActionEnum::CANCELLED,
    ] as $status) {
        LeaveRequest::factory()->create([
            'employee_id' => $employeeAtEntityA->id,
            'status' => $status->value,
            'start_date' => $now->subDay()->toDateString(),
            'end_date' => $now->addDay()->toDateString(),
        ]);
    }

    ShortLeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    foreach ([
        WorkflowActionEnum::APPROVED,
        WorkflowActionEnum::REJECTED,
        WorkflowActionEnum::CANCELLED,
    ] as $status) {
        ShortLeaveRequest::factory()->create([
            'employee_id' => $employeeAtEntityA->id,
            'status' => $status->value,
        ]);
    }

    Letter::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => LetterStatusEnum::PENDING,
    ]);
    Letter::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => LetterStatusEnum::DONE,
    ]);
    FamilyVisit::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => FamilyVisitStatusEnum::PENDING,
    ]);
    FamilyVisit::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => FamilyVisitStatusEnum::ATTESTED,
    ]);
    Visa::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => VisaStatusEnum::PENDING,
    ]);
    Visa::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => VisaStatusEnum::PROCESSING,
    ]);
    Visa::factory()->create([
        'employee_id' => $employeeAtEntityA->id,
        'status' => VisaStatusEnum::ISSUED,
    ]);
    LeaveRequest::factory()->create([
        'employee_id' => $employeeAtEntityB->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);

    $query = resolve(HRDashboardInsightsQuery::class);
    $entityInsights = $query->run(
        new HRDashboardFiltersData(entityId: $entityA->id),
        $now,
    );
    $groupInsights = $query->run(new HRDashboardFiltersData, $now);

    $entityBreakdown = collect($entityInsights->requestsBreakdown)->keyBy('requestType');

    expect($entityBreakdown['leave']->pendingCount)->toBe(1)
        ->and($entityBreakdown['leave']->completedCount)->toBe(3)
        ->and($entityBreakdown['shortLeave']->pendingCount)->toBe(1)
        ->and($entityBreakdown['shortLeave']->completedCount)->toBe(3)
        ->and($entityBreakdown['letter']->pendingCount)->toBe(1)
        ->and($entityBreakdown['letter']->completedCount)->toBe(1)
        ->and($entityBreakdown['familyVisit']->pendingCount)->toBe(1)
        ->and($entityBreakdown['familyVisit']->completedCount)->toBe(1)
        ->and($entityBreakdown['visa']->pendingCount)->toBe(1)
        ->and($entityBreakdown['visa']->completedCount)->toBe(1)
        ->and($entityInsights->companyComparison[0]->pendingRequests)->toBe(5)
        ->and($entityInsights->companyComparison[0]->employeesAwayToday)->toBe(1)
        ->and($entityInsights->companyComparison[0]->activeEmployees)->toBe(1)
        ->and($groupInsights->isGroupScope)->toBeTrue()
        ->and($groupInsights->companyComparison)->toHaveCount(2)
        ->and($groupInsights->companyComparison[0]->pendingRequests)->toBe(5)
        ->and($groupInsights->companyComparison[1]->pendingRequests)->toBe(1);
})->skip();
