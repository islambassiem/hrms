<?php

declare(strict_types=1);

namespace App\Queries\HR;

use App\Data\HR\HRDashboardActionCenterData;
use App\Data\HR\HRDashboardActionRequestData;
use App\Data\HR\HRDashboardFiltersData;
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
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

final readonly class HRDashboardActionCenterQuery
{
    public function __construct(
        private HRDashboardEmployeeScopeQuery $employeeScope,
    ) {}

    public function run(
        HRDashboardFiltersData $filters,
        CarbonImmutable $now,
    ): HRDashboardActionCenterData {
        $requests = [
            ...$this->leaveRequests($filters)
                ->get()
                ->map(fn (LeaveRequest $request): HRDashboardActionRequestData => $this->requestData(
                    id: $request->id,
                    requestType: 'leave',
                    employee: $request->employee,
                    submittedAt: $request->created_at,
                    now: $now,
                ))
                ->all(),
            ...$this->shortLeaveRequests($filters)
                ->get()
                ->map(fn (ShortLeaveRequest $request): HRDashboardActionRequestData => $this->requestData(
                    id: $request->id,
                    requestType: 'shortLeave',
                    employee: $request->employee,
                    submittedAt: $request->created_at,
                    now: $now,
                ))
                ->all(),
            ...$this->letterRequests($filters)
                ->get()
                ->map(fn (Letter $request): HRDashboardActionRequestData => $this->requestData(
                    id: $request->id,
                    requestType: 'letter',
                    employee: $request->employee,
                    submittedAt: $request->created_at,
                    now: $now,
                ))
                ->all(),
            ...$this->familyVisitRequests($filters)
                ->get()
                ->map(fn (FamilyVisit $request): HRDashboardActionRequestData => $this->requestData(
                    id: $request->id,
                    requestType: 'familyVisit',
                    employee: $request->employee,
                    submittedAt: $request->created_at,
                    now: $now,
                ))
                ->all(),
            ...$this->visaRequests($filters)
                ->get()
                ->map(fn (Visa $request): HRDashboardActionRequestData => $this->requestData(
                    id: $request->id,
                    requestType: 'visa',
                    employee: $request->employee,
                    submittedAt: $request->created_at,
                    now: $now,
                ))
                ->all(),
        ];

        usort(
            $requests,
            static fn (
                HRDashboardActionRequestData $left,
                HRDashboardActionRequestData $right,
            ): int => $right->submittedAt <=> $left->submittedAt,
        );

        return new HRDashboardActionCenterData(requests: $requests);
    }

    /**
     * @return Builder<LeaveRequest>
     */
    private function leaveRequests(HRDashboardFiltersData $filters): Builder
    {
        return LeaveRequest::query()
            ->with('employee.department')
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', WorkflowActionEnum::PENDING->value);
    }

    /**
     * @return Builder<ShortLeaveRequest>
     */
    private function shortLeaveRequests(HRDashboardFiltersData $filters): Builder
    {
        return ShortLeaveRequest::query()
            ->with('employee.department')
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', WorkflowActionEnum::PENDING->value);
    }

    /**
     * @return Builder<Letter>
     */
    private function letterRequests(HRDashboardFiltersData $filters): Builder
    {
        return Letter::query()
            ->with('employee.department')
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', LetterStatusEnum::PENDING->value);
    }

    /**
     * @return Builder<FamilyVisit>
     */
    private function familyVisitRequests(HRDashboardFiltersData $filters): Builder
    {
        return FamilyVisit::query()
            ->with('employee.department')
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', FamilyVisitStatusEnum::PENDING->value);
    }

    /**
     * @return Builder<Visa>
     */
    private function visaRequests(HRDashboardFiltersData $filters): Builder
    {
        return Visa::query()
            ->with('employee.department')
            ->whereIn('employee_id', $this->employeeScope->activeEmployeeIds($filters))
            ->where('status', VisaStatusEnum::PENDING->value);
    }

    private function requestData(
        int $id,
        string $requestType,
        ?Employee $employee,
        ?CarbonInterface $submittedAt,
        CarbonImmutable $now,
    ): HRDashboardActionRequestData {
        if (! $employee instanceof Employee) {
            throw new LogicException('The HR Action Center request requires an Employee.');
        }

        $company = $employee->department;

        if (! $company instanceof Department) {
            throw new LogicException('The HR Action Center request requires an Employee Department.');
        }

        if (! $submittedAt instanceof CarbonInterface) {
            throw new LogicException('The HR Action Center request requires a submission timestamp.');
        }

        $submittedAt = CarbonImmutable::instance($submittedAt);

        return new HRDashboardActionRequestData(
            id: $id,
            requestType: $requestType,
            employeeName: $employee->name,
            companyName: $company->name,
            submittedAt: $submittedAt,
            statusLabel: __('Pending'),
            isOlderThan48Hours: $submittedAt->lessThan($now->subHours(48)),
        );
    }
}
