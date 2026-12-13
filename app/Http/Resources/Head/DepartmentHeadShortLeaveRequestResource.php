<?php

declare(strict_types=1);

namespace App\Http\Resources\Head;

use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\ShortLeaveType;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\Models\Role;

/**
 * @mixin ShortLeaveRequest
 */
final class DepartmentHeadShortLeaveRequestResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var CarbonImmutable $date */
        $date = $this->short_leave_date;

        /** @var CarbonImmutable $from */
        $from = $this->short_leave_from;

        /** @var CarbonImmutable $to */
        $to = $this->short_leave_to;

        /** @var CarbonInterface $submittedAt */
        $submittedAt = $this->created_at;

        $employee = $this->relationLoaded('employee')
            ? $this->getRelation('employee')
            : null;
        $shortLeaveType = $this->relationLoaded('shortLeaveType')
            ? $this->getRelation('shortLeaveType')
            : null;

        return [
            'id' => $this->id,
            'employee' => $employee instanceof Employee ? [
                'id' => $employee->id,
                'name' => $employee->name,
                'employeeCode' => $employee->employee_code,
            ] : null,
            'shortLeaveType' => $shortLeaveType instanceof ShortLeaveType ? [
                'id' => $shortLeaveType->id,
                'name' => $shortLeaveType->name,
            ] : null,
            'date' => $date->toDateString(),
            'from' => $from->format('H:i'),
            'to' => $to->format('H:i'),
            'status' => $this->status,
            'submittedDate' => $submittedAt->toDateString(),
            'canDecide' => $this->canDecide($request),
        ];
    }

    private function canDecide(Request $request): bool
    {
        $user = $request->user();
        $head = $request->attributes->get('head');

        if (! $user instanceof User
            || ! $head instanceof Employee
            || ! $this->relationLoaded('workflowActions')
            || $this->status !== WorkflowActionEnum::PENDING->value
            || ! $user->hasRole(RoleEnum::DEPARTMENT_HEAD->value)) {
            return false;
        }

        $nextAction = collect($this->loadedWorkflowActions())
            ->filter(
                fn (WorkflowAction $action): bool => $this->workflowActionValue($action) === WorkflowActionEnum::PENDING->value,
            )
            ->sortBy(function (WorkflowAction $action): array {
                $step = $action->relationLoaded('workflowStep')
                    ? $action->getRelation('workflowStep')
                    : null;

                return [
                    $step instanceof WorkflowStep ? $step->step_order : PHP_INT_MAX,
                    $action->id,
                ];
            })
            ->first();

        if (! $nextAction instanceof WorkflowAction || $nextAction->actor_id !== $head->id) {
            return false;
        }

        $role = $nextAction->relationLoaded('role')
            ? $nextAction->getRelation('role')
            : null;

        return $role instanceof Role
            && $role->name === RoleEnum::DEPARTMENT_HEAD->value;
    }

    /** @return list<WorkflowAction> */
    private function loadedWorkflowActions(): array
    {
        $actions = $this->getRelation('workflowActions');

        if (! is_iterable($actions)) {
            return [];
        }

        $workflowActions = [];

        foreach ($actions as $action) {
            if ($action instanceof WorkflowAction) {
                $workflowActions[] = $action;
            }
        }

        return $workflowActions;
    }

    private function workflowActionValue(WorkflowAction $workflowAction): string
    {
        $action = $workflowAction->getRawOriginal('action');

        return is_string($action) ? $action : '';
    }
}
