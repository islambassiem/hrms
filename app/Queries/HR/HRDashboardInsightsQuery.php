<?php

declare(strict_types=1);

namespace App\Queries\HR;

use App\Data\HR\HRDashboardCompanyComparisonData;
use App\Data\HR\HRDashboardFiltersData;
use App\Data\HR\HRDashboardInsightsData;
use App\Data\HR\HRDashboardRecentQualificationData;
use App\Data\HR\HRDashboardRequestBreakdownData;
use App\Data\HR\HRDashboardUpcomingLeaveData;
use App\Enums\FamilyVisitStatusEnum;
use App\Enums\LetterStatusEnum;
use App\Enums\VisaStatusEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Department;
use App\Models\Lookup\LeaveType;
use App\Models\Lookup\ScientificDegree;
use App\Models\Lookup\Speciality;
use App\Models\Qualifications\Qualification;
use App\Models\Request\FamilyVisit;
use App\Models\Request\Letter;
use App\Models\Request\Visa;
use App\Models\ShortLeave\ShortLeaveRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

final readonly class HRDashboardInsightsQuery
{
    public function __construct(
        private HRDashboardEmployeeScopeQuery $employeeScope,
    ) {}

    public function run(
        HRDashboardFiltersData $filters,
        CarbonImmutable $now,
    ): HRDashboardInsightsData {
        return new HRDashboardInsightsData(
            upcomingLeaves: $this->upcomingLeaves($filters, $now),
            recentQualifications: $this->recentQualifications($filters),
            requestsBreakdown: $this->requestsBreakdown($filters),
            companyComparison: $this->companyComparison($filters, $now),
            isGroupScope: $filters->entityId === null,
        );
    }

    /**
     * @return list<HRDashboardUpcomingLeaveData>
     */
    private function upcomingLeaves(
        HRDashboardFiltersData $filters,
        CarbonImmutable $now,
    ): array {
        /** @var list<HRDashboardUpcomingLeaveData> $leaves */
        $leaves = LeaveRequest::query()
            ->with(['employee.department', 'leaveType'])
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', WorkflowActionEnum::APPROVED->value)
            ->whereDate('start_date', '>=', $now->toDateString())
            ->whereDate('start_date', '<=', $now->addDays(7)->toDateString())
            ->orderBy('start_date')
            ->orderBy('id')
            ->limit(5)
            ->get()
            ->map(fn (LeaveRequest $leave): HRDashboardUpcomingLeaveData => $this->upcomingLeaveData($leave))
            ->values()
            ->all();

        return $leaves;
    }

    /**
     * @return list<HRDashboardRecentQualificationData>
     */
    private function recentQualifications(HRDashboardFiltersData $filters): array
    {
        /** @var list<HRDashboardRecentQualificationData> $qualifications */
        $qualifications = Qualification::query()
            ->with([
                'employee.department',
                'scientificDegree',
                'major',
            ])
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(fn (Qualification $qualification): HRDashboardRecentQualificationData => $this->recentQualificationData($qualification))
            ->values()
            ->all();

        return $qualifications;
    }

    /**
     * @return list<HRDashboardRequestBreakdownData>
     */
    private function requestsBreakdown(HRDashboardFiltersData $filters): array
    {
        return [
            new HRDashboardRequestBreakdownData(
                requestType: 'leave',
                pendingCount: $this->pendingLeaveRequests($filters),
                completedCount: $this->completedLeaveRequests($filters),
            ),
            new HRDashboardRequestBreakdownData(
                requestType: 'shortLeave',
                pendingCount: $this->pendingShortLeaveRequests($filters),
                completedCount: $this->completedShortLeaveRequests($filters),
            ),
            new HRDashboardRequestBreakdownData(
                requestType: 'letter',
                pendingCount: $this->pendingLetters($filters),
                completedCount: $this->completedLetters($filters),
            ),
            new HRDashboardRequestBreakdownData(
                requestType: 'familyVisit',
                pendingCount: $this->pendingFamilyVisits($filters),
                completedCount: $this->completedFamilyVisits($filters),
            ),
            new HRDashboardRequestBreakdownData(
                requestType: 'visa',
                pendingCount: $this->pendingVisas($filters),
                completedCount: $this->completedVisas($filters),
            ),
        ];
    }

    /**
     * @return list<HRDashboardCompanyComparisonData>
     */
    private function companyComparison(
        HRDashboardFiltersData $filters,
        CarbonImmutable $now,
    ): array {
        /** @var list<HRDashboardCompanyComparisonData> $companies */
        $companies = $this->employeeScope
            ->entities()
            ->when(
                $filters->entityId,
                static fn (Builder $query, int $entityId): Builder => $query->whereKey($entityId),
            )
            ->get()
            ->map(function (Department $entity) use ($now): HRDashboardCompanyComparisonData {
                $entityFilters = new HRDashboardFiltersData(entityId: $entity->id);

                return new HRDashboardCompanyComparisonData(
                    companyId: $entity->id,
                    companyName: $entity->name,
                    activeEmployees: $this->employeeScope->activeEmployees($entityFilters)->count(),
                    pendingRequests: $this->pendingRequestCount($entityFilters),
                    employeesAwayToday: $this->employeesAwayToday($entityFilters, $now),
                );
            })
            ->values()
            ->all();

        return $companies;
    }

    private function pendingRequestCount(HRDashboardFiltersData $filters): int
    {
        return $this->pendingLeaveRequests($filters)
            + $this->pendingShortLeaveRequests($filters)
            + $this->pendingLetters($filters)
            + $this->pendingFamilyVisits($filters)
            + $this->pendingVisas($filters);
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

    private function pendingLeaveRequests(HRDashboardFiltersData $filters): int
    {
        return LeaveRequest::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', WorkflowActionEnum::PENDING->value)
            ->count();
    }

    private function completedLeaveRequests(HRDashboardFiltersData $filters): int
    {
        return LeaveRequest::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->whereIn('status', [
                WorkflowActionEnum::APPROVED->value,
                WorkflowActionEnum::REJECTED->value,
                WorkflowActionEnum::CANCELLED->value,
            ])
            ->count();
    }

    private function pendingShortLeaveRequests(HRDashboardFiltersData $filters): int
    {
        return ShortLeaveRequest::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', WorkflowActionEnum::PENDING->value)
            ->count();
    }

    private function completedShortLeaveRequests(HRDashboardFiltersData $filters): int
    {
        return ShortLeaveRequest::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->whereIn('status', [
                WorkflowActionEnum::APPROVED->value,
                WorkflowActionEnum::REJECTED->value,
                WorkflowActionEnum::CANCELLED->value,
            ])
            ->count();
    }

    private function pendingLetters(HRDashboardFiltersData $filters): int
    {
        return Letter::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', LetterStatusEnum::PENDING->value)
            ->count();
    }

    private function completedLetters(HRDashboardFiltersData $filters): int
    {
        return Letter::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', LetterStatusEnum::DONE->value)
            ->count();
    }

    private function pendingFamilyVisits(HRDashboardFiltersData $filters): int
    {
        return FamilyVisit::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', FamilyVisitStatusEnum::PENDING->value)
            ->count();
    }

    private function completedFamilyVisits(HRDashboardFiltersData $filters): int
    {
        return FamilyVisit::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', FamilyVisitStatusEnum::ATTESTED->value)
            ->count();
    }

    private function pendingVisas(HRDashboardFiltersData $filters): int
    {
        return Visa::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', VisaStatusEnum::PENDING->value)
            ->count();
    }

    private function completedVisas(HRDashboardFiltersData $filters): int
    {
        return Visa::query()
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', VisaStatusEnum::ISSUED->value)
            ->count();
    }

    private function upcomingLeaveData(LeaveRequest $leave): HRDashboardUpcomingLeaveData
    {
        $employee = $leave->employee;
        $company = $employee?->department;
        $leaveType = $leave->leaveType;

        if (! $employee instanceof Employee || ! $company instanceof Department || ! $leaveType instanceof LeaveType) {
            throw new LogicException('An upcoming Leave requires an Employee, Entity Department, and Leave Type.');
        }

        return new HRDashboardUpcomingLeaveData(
            id: $leave->id,
            employeeName: $employee->name,
            companyName: $company->name,
            leaveType: $leaveType->name,
            startDate: CarbonImmutable::parse($leave->start_date),
            endDate: CarbonImmutable::parse($leave->end_date),
        );
    }

    private function recentQualificationData(Qualification $qualification): HRDashboardRecentQualificationData
    {
        $employee = $qualification->employee;
        $company = $employee?->department;
        $degree = $qualification->scientificDegree;
        $major = $qualification->major;

        if (! $employee instanceof Employee || ! $company instanceof Department) {
            throw new LogicException('A qualification update requires an Employee and Entity Department.');
        }

        $qualificationName = $degree instanceof ScientificDegree
            ? $degree->name
            : ($major instanceof Speciality ? $major->name : null);

        if (! is_string($qualificationName)) {
            throw new LogicException('A qualification update requires a scientific degree or major.');
        }

        return new HRDashboardRecentQualificationData(
            id: $qualification->id,
            employeeName: $employee->name,
            companyName: $company->name,
            qualification: $qualificationName,
            updatedAt: CarbonImmutable::parse($qualification->updated_at),
        );
    }
}
