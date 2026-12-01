<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Data\HR\HRDashboardCompanyComparisonData;
use App\Data\HR\HRDashboardInsightsData;
use App\Data\HR\HRDashboardRecentQualificationData;
use App\Data\HR\HRDashboardRequestBreakdownData;
use App\Data\HR\HRDashboardUpcomingLeaveData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use LogicException;

final class HRDashboardInsightsResource extends JsonResource
{
    /**
     * @return array{
     *     upcomingLeaves: array{status: 'available', items: list<array{id: int, employeeName: string, companyName: string, leaveType: string, startDate: string, endDate: string}>},
     *     recentQualifications: array{status: 'available', items: list<array{id: int, employeeName: string, companyName: string, qualification: string, updatedAt: string}>},
     *     requestsBreakdown: array{status: 'available', items: list<array{requestType: string, pendingCount: int, completedCount: int}>},
     *     companyComparison: array{status: 'available', presentation: 'comparison'|'summary', items: list<array{companyId: int, companyName: string, activeEmployees: int, pendingRequests: int, employeesAwayToday: int}>}
     * }
     */
    public function toArray(Request $request): array
    {
        return self::data($this->insights());
    }

    /**
     * @return array{
     *     upcomingLeaves: array{status: 'available', items: list<array{id: int, employeeName: string, companyName: string, leaveType: string, startDate: string, endDate: string}>},
     *     recentQualifications: array{status: 'available', items: list<array{id: int, employeeName: string, companyName: string, qualification: string, updatedAt: string}>},
     *     requestsBreakdown: array{status: 'available', items: list<array{requestType: string, pendingCount: int, completedCount: int}>},
     *     companyComparison: array{status: 'available', presentation: 'comparison'|'summary', items: list<array{companyId: int, companyName: string, activeEmployees: int, pendingRequests: int, employeesAwayToday: int}>}
     * }
     */
    public static function data(HRDashboardInsightsData $insights): array
    {
        /** @var list<array{id: int, employeeName: string, companyName: string, leaveType: string, startDate: string, endDate: string}> $upcomingLeaves */
        $upcomingLeaves = array_map(
            static fn (HRDashboardUpcomingLeaveData $leave): array => [
                'id' => $leave->id,
                'employeeName' => $leave->employeeName,
                'companyName' => $leave->companyName,
                'leaveType' => $leave->leaveType,
                'startDate' => $leave->startDate->toDateString(),
                'endDate' => $leave->endDate->toDateString(),
            ],
            $insights->upcomingLeaves,
        );

        /** @var list<array{id: int, employeeName: string, companyName: string, qualification: string, updatedAt: string}> $recentQualifications */
        $recentQualifications = array_map(
            static fn (HRDashboardRecentQualificationData $qualification): array => [
                'id' => $qualification->id,
                'employeeName' => $qualification->employeeName,
                'companyName' => $qualification->companyName,
                'qualification' => $qualification->qualification,
                'updatedAt' => $qualification->updatedAt->toIso8601String(),
            ],
            $insights->recentQualifications,
        );

        /** @var list<array{requestType: string, pendingCount: int, completedCount: int}> $requestsBreakdown */
        $requestsBreakdown = array_map(
            static fn (HRDashboardRequestBreakdownData $breakdown): array => [
                'requestType' => $breakdown->requestType,
                'pendingCount' => $breakdown->pendingCount,
                'completedCount' => $breakdown->completedCount,
            ],
            $insights->requestsBreakdown,
        );

        /** @var list<array{companyId: int, companyName: string, activeEmployees: int, pendingRequests: int, employeesAwayToday: int}> $companyComparison */
        $companyComparison = array_map(
            static fn (HRDashboardCompanyComparisonData $company): array => [
                'companyId' => $company->companyId,
                'companyName' => $company->companyName,
                'activeEmployees' => $company->activeEmployees,
                'pendingRequests' => $company->pendingRequests,
                'employeesAwayToday' => $company->employeesAwayToday,
            ],
            $insights->companyComparison,
        );

        return [
            'upcomingLeaves' => [
                'status' => 'available',
                'items' => $upcomingLeaves,
            ],
            'recentQualifications' => [
                'status' => 'available',
                'items' => $recentQualifications,
            ],
            'requestsBreakdown' => [
                'status' => 'available',
                'items' => $requestsBreakdown,
            ],
            'companyComparison' => [
                'status' => 'available',
                'presentation' => $insights->isGroupScope ? 'comparison' : 'summary',
                'items' => $companyComparison,
            ],
        ];
    }

    private function insights(): HRDashboardInsightsData
    {
        throw_unless(
            $this->resource instanceof HRDashboardInsightsData,
            LogicException::class,
            'The HR dashboard insights resource requires insight data.',
        );

        return $this->resource;
    }
}
