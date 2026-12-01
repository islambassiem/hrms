<?php

declare(strict_types=1);

use App\Data\HR\HRDashboardActionCenterData;
use App\Data\HR\HRDashboardActionRequestData;
use App\Data\HR\HRDashboardCompanyComparisonData;
use App\Data\HR\HRDashboardData;
use App\Data\HR\HRDashboardInsightsData;
use App\Data\HR\HRDashboardMetricsData;
use App\Data\HR\HRDashboardRecentQualificationData;
use App\Data\HR\HRDashboardRequestBreakdownData;
use App\Data\HR\HRDashboardUpcomingLeaveData;
use App\Enums\DepartmentTypeEnum;
use App\Http\Resources\HR\HRDashboardResource;
use App\Models\Lookup\Department;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

test('the HR dashboard resource serializes selected Entity scope with live insight data', function (): void {
    $entity = Department::factory()->create([
        'type' => DepartmentTypeEnum::ENTITY->value,
        'name_en' => 'Medical Services',
        'name_ar' => 'الخدمات الطبية',
    ]);

    $dashboard = new HRDashboardData(
        entities: $entity->newCollection([$entity]),
        metrics: new HRDashboardMetricsData(
            pendingRequests: 5,
            employeesAwayToday: 2,
            newRequests: 3,
            totalActiveEmployees: 10,
            maleActiveEmployees: 4,
            femaleActiveEmployees: 6,
        ),
        actionCenter: new HRDashboardActionCenterData(requests: [
            new HRDashboardActionRequestData(
                id: 20,
                requestType: 'leave',
                employeeName: 'Sara Employee',
                companyName: 'Medical Services',
                submittedAt: CarbonImmutable::parse('2026-11-18 10:00:00'),
                statusLabel: 'Pending',
                isOlderThan48Hours: false,
            ),
        ]),
        insights: new HRDashboardInsightsData(
            upcomingLeaves: [
                new HRDashboardUpcomingLeaveData(
                    id: 30,
                    employeeName: 'Sara Employee',
                    companyName: 'Medical Services',
                    leaveType: 'Annual Leave',
                    startDate: CarbonImmutable::parse('2026-11-20'),
                    endDate: CarbonImmutable::parse('2026-11-22'),
                ),
            ],
            recentQualifications: [
                new HRDashboardRecentQualificationData(
                    id: 40,
                    employeeName: 'Sara Employee',
                    companyName: 'Medical Services',
                    qualification: 'Bachelor of Science',
                    updatedAt: CarbonImmutable::parse('2026-11-18 10:00:00'),
                ),
            ],
            requestsBreakdown: [
                new HRDashboardRequestBreakdownData(
                    requestType: 'leave',
                    pendingCount: 2,
                    completedCount: 4,
                ),
            ],
            companyComparison: [
                new HRDashboardCompanyComparisonData(
                    companyId: $entity->id,
                    companyName: 'Medical Services',
                    activeEmployees: 10,
                    pendingRequests: 5,
                    employeesAwayToday: 2,
                ),
            ],
            isGroupScope: false,
        ),
        selectedEntityId: $entity->id,
    );

    $result = HRDashboardResource::make($dashboard)->resolve(Request::create('/hr'));

    expect($result)->toBe([
        'companyScope' => [
            'options' => [
                ['kind' => 'group', 'label' => 'All Companies'],
                [
                    'kind' => 'entity',
                    'entityId' => $entity->id,
                    'label' => 'Medical Services',
                ],
            ],
            'selected' => ['kind' => 'entity', 'entityId' => $entity->id],
        ],
        'metrics' => [
            'pendingRequests' => 5,
            'employeesAwayToday' => 2,
            'newRequests' => 3,
            'totalActiveEmployees' => [
                'total' => 10,
                'male' => 4,
                'female' => 6,
            ],
        ],
        'actionCenter' => [
            'status' => 'available',
            'requests' => [[
                'id' => 20,
                'requestType' => 'leave',
                'employeeName' => 'Sara Employee',
                'companyName' => 'Medical Services',
                'submittedAt' => '2026-11-18T10:00:00+00:00',
                'statusLabel' => 'Pending',
                'isOlderThan48Hours' => false,
            ]],
        ],
        'upcomingLeaves' => [
            'status' => 'available',
            'items' => [[
                'id' => 30,
                'employeeName' => 'Sara Employee',
                'companyName' => 'Medical Services',
                'leaveType' => 'Annual Leave',
                'startDate' => '2026-11-20',
                'endDate' => '2026-11-22',
            ]],
        ],
        'recentQualifications' => [
            'status' => 'available',
            'items' => [[
                'id' => 40,
                'employeeName' => 'Sara Employee',
                'companyName' => 'Medical Services',
                'qualification' => 'Bachelor of Science',
                'updatedAt' => '2026-11-18T10:00:00+00:00',
            ]],
        ],
        'requestsBreakdown' => [
            'status' => 'available',
            'items' => [[
                'requestType' => 'leave',
                'pendingCount' => 2,
                'completedCount' => 4,
            ]],
        ],
        'companyComparison' => [
            'status' => 'available',
            'presentation' => 'summary',
            'items' => [[
                'companyId' => $entity->id,
                'companyName' => 'Medical Services',
                'activeEmployees' => 10,
                'pendingRequests' => 5,
                'employeesAwayToday' => 2,
            ]],
        ],
    ]);
});
