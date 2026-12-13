<?php

declare(strict_types=1);

namespace App\Queries\HR;

use App\Data\HR\HRShortLeaveRequestFiltersData;
use App\Models\Employee\Employee;
use App\Models\Lookup\ShortLeaveType;
use App\Models\ShortLeave\ShortLeaveRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class HRShortLeaveRequestQuery
{
    /**
     * @return Builder<ShortLeaveRequest>
     */
    public function run(HRShortLeaveRequestFiltersData $filters): Builder
    {
        return ShortLeaveRequest::query()
            ->with([
                'employee.department',
                'employee.gender',
                'shortLeaveType',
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
                $filters->shortLeaveTypeId,
                fn (Builder $query, int $shortLeaveTypeId): Builder => $query->where(
                    'short_leave_type_id',
                    $shortLeaveTypeId,
                ),
            )
            ->when(
                $filters->status,
                fn (Builder $query, string $status): Builder => $query->where('status', $status),
            )
            ->when(
                $filters->startDate,
                fn (Builder $query, CarbonImmutable $startDate): Builder => $query->whereDate(
                    'short_leave_date',
                    '>=',
                    $startDate,
                ),
            )
            ->when(
                $filters->endDate,
                fn (Builder $query, CarbonImmutable $endDate): Builder => $query->whereDate(
                    'short_leave_date',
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
     * @return Builder<ShortLeaveType>
     */
    public function shortLeaveTypes(): Builder
    {
        return ShortLeaveType::query()
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
