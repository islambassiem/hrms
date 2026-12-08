<?php

declare(strict_types=1);

namespace App\Queries\HR;

use App\Data\HR\HRLeaveRequestFiltersData;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\LeaveType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class HRLeaveRequestQuery
{
    /**
     * @return Builder<LeaveRequest>
     */
    public function run(HRLeaveRequestFiltersData $filters): Builder
    {
        return LeaveRequest::query()
            ->with([
                'employee.department',
                'employee.gender',
                'leaveType',
                'workflowActions.workflowStep',
            ])
            ->when(
                $filters->employeeId,
                fn (Builder $query, int $employeeId): Builder => $query->where('employee_id', $employeeId),
            )
            ->when(
                $filters->departmentId,
                fn (Builder $query, int $departmentId): Builder => $query->whereHas(
                    'employee',
                    fn (Builder $employee): Builder => $employee->where('department_id', $departmentId),
                ),
            )
            ->when(
                $filters->genderId,
                fn (Builder $query, int $genderId): Builder => $query->whereHas(
                    'employee',
                    fn (Builder $employee): Builder => $employee->where('gender_id', $genderId),
                ),
            )
            ->when(
                $filters->leaveTypeId,
                fn (Builder $query, int $leaveTypeId): Builder => $query->where('leave_type_id', $leaveTypeId),
            )
            ->when(
                $filters->status,
                fn (Builder $query, string $status): Builder => $query->where('status', $status),
            )
            ->when(
                $filters->startDate,
                fn (Builder $query, CarbonImmutable $startDate): Builder => $query->whereDate(
                    'end_date',
                    '>=',
                    $startDate,
                ),
            )
            ->when(
                $filters->endDate,
                fn (Builder $query, CarbonImmutable $endDate): Builder => $query->whereDate(
                    'start_date',
                    '<=',
                    $endDate,
                ),
            )
            ->latest();
    }

    /**
     * @return Builder<Employee>
     */
    public function employees(): Builder
    {
        return Employee::query()
            ->orderBy('employee_code')
            ->orderBy('id');
    }

    /**
     * @return Builder<LeaveType>
     */
    public function leaveTypes(): Builder
    {
        return LeaveType::query()
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
