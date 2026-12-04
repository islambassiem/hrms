<?php

declare(strict_types=1);

namespace App\Queries\HR;

use App\Data\HR\HRDashboardData;
use App\Data\HR\HRDashboardFiltersData;
use App\Data\HR\HRDashboardMetricsData;
use App\Enums\FamilyVisitStatusEnum;
use App\Enums\LetterStatusEnum;
use App\Enums\VisaStatusEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Gender;
use App\Models\Organization\Organization;
use App\Models\Request\FamilyVisit;
use App\Models\Request\Letter;
use App\Models\Request\Visa;
use App\Models\ShortLeave\ShortLeaveRequest;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

final readonly class HRDashboardQuery
{
    public function __construct(
        private HRDashboardEmployeeScopeQuery $employeeScope,
        private HRDashboardActionCenterQuery $actionCenter,
        private HRDashboardInsightsQuery $insights,
    ) {}

    public function run(
        HRDashboardFiltersData $filters,
        CarbonImmutable $now,
    ): HRDashboardData {
        return new HRDashboardData(
            entities: $this->entities()->get(),
            metrics: $this->metrics($filters, $now),
            actionCenter: $this->actionCenter->run($filters, $now),
            insights: $this->insights->run($filters, $now),
            selectedEntityId: $filters->entityId,
        );
    }

    /**
     * @return Builder<Organization>
     */
    public function entities(): Builder
    {
        return $this->employeeScope->entities();
    }

    private function metrics(
        HRDashboardFiltersData $filters,
        CarbonImmutable $now,
    ): HRDashboardMetricsData {
        return new HRDashboardMetricsData(
            pendingRequests: $this->pendingRequests($filters),
            employeesAwayToday: $this->employeesAwayToday($filters, $now),
            newRequests: $this->newRequests($filters, $now),
            totalActiveEmployees: $this->activeEmployeeCount($filters),
            maleActiveEmployees: $this->activeEmployeeCount($filters, Gender::MALE),
            femaleActiveEmployees: $this->activeEmployeeCount($filters, Gender::FEMALE),
        );
    }

    private function activeEmployeeCount(
        HRDashboardFiltersData $filters,
        ?int $genderId = null,
    ): int {
        return $this->employeeScope->activeEmployees($filters)
            ->when(
                $genderId,
                static fn (Builder $query, int $genderId): Builder => $query
                    ->where('gender_id', $genderId),
            )
            ->count();
    }

    private function pendingRequests(HRDashboardFiltersData $filters): int
    {
        return LeaveRequest::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', WorkflowActionEnum::PENDING->value)
            ->count()
            + ShortLeaveRequest::query()
                ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
                ->where('status', WorkflowActionEnum::PENDING->value)
                ->count()
            + Letter::query()
                ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
                ->where('status', LetterStatusEnum::PENDING->value)
                ->count()
            + FamilyVisit::query()
                ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
                ->where('status', FamilyVisitStatusEnum::PENDING->value)
                ->count()
            + Visa::query()
                ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
                ->where('status', VisaStatusEnum::PENDING->value)
                ->count();
    }

    private function employeesAwayToday(
        HRDashboardFiltersData $filters,
        CarbonImmutable $now,
    ): int {
        return LeaveRequest::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', WorkflowActionEnum::APPROVED->value)
            ->whereDate('start_date', '<=', $now->toDateString())
            ->whereDate('end_date', '>=', $now->toDateString())
            ->distinct()
            ->count('employee_id');
    }

    private function newRequests(
        HRDashboardFiltersData $filters,
        CarbonImmutable $now,
    ): int {
        $currentWeekStart = $now->startOfWeek(CarbonInterface::MONDAY);

        return LeaveRequest::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->whereBetween('created_at', [$currentWeekStart, $now])
            ->count()
            + ShortLeaveRequest::query()
                ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
                ->whereBetween('created_at', [$currentWeekStart, $now])
                ->count()
            + Letter::query()
                ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
                ->whereBetween('created_at', [$currentWeekStart, $now])
                ->count()
            + FamilyVisit::query()
                ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
                ->whereBetween('created_at', [$currentWeekStart, $now])
                ->count()
            + Visa::query()
                ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
                ->whereBetween('created_at', [$currentWeekStart, $now])
                ->count();
    }
}
