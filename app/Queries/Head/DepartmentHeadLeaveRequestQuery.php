<?php

declare(strict_types=1);

namespace App\Queries\Head;

use App\Data\Head\DepartmentHeadLeaveFiltersData;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\LeaveType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final class DepartmentHeadLeaveRequestQuery
{
    /**
     * @return Builder<LeaveRequest>
     */
    public function run(Employee $departmentHead, DepartmentHeadLeaveFiltersData $filters): Builder
    {
        return LeaveRequest::query()
            ->with([
                'employee',
                'leaveType',
                'workflowActions.workflowStep',
                'workflowActions.role',
            ])
            ->where(function (Builder $query) use ($departmentHead): void {
                $query
                    ->whereHas('employee', fn (Builder $employee): Builder => $employee
                        ->where('head_id', $departmentHead->id)
                        ->where('is_active', true))
                    ->orWhereHas('workflowActions', fn (Builder $workflowAction): Builder => $workflowAction
                        ->where('actor_id', $departmentHead->id)
                        ->where('action', WorkflowActionEnum::PENDING->value));
            })
            ->when(
                $filters->employeeId,
                fn ($query, int $employeeId): Builder => $query->where('employee_id', $employeeId),
            )
            ->when(
                $filters->leaveTypeId,
                fn ($query, int $leaveTypeId): Builder => $query->where('leave_type_id', $leaveTypeId),
            )
            ->when(
                $filters->status,
                fn ($query, string $status): Builder => $query->where('status', $status),
            )
            ->when(
                $filters->startDate,
                fn ($query, CarbonImmutable $startDate): Builder => $query->whereDate(
                    'start_date',
                    '>=',
                    $startDate,
                ),
            )
            ->when(
                $filters->endDate,
                fn ($query, CarbonImmutable $endDate): Builder => $query->whereDate(
                    'end_date',
                    '<=',
                    $endDate,
                ),
            )
            ->latest();
    }

    /**
     * @return Builder<Employee>
     */
    public function activeSubordinates(Employee $head): Builder
    {
        return Employee::query()
            ->where('head_id', $head->id)
            ->where('is_active', true)
            ->orderBy('employee_code');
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
