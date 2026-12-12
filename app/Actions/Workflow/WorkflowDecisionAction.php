<?php

declare(strict_types=1);

namespace App\Actions\Workflow;

use App\Concerns\Workflow\WorkflowDecisionValidationRules;
use App\Data\Workflow\WorkflowDecisionConstraint;
use App\Data\Workflow\WorkflowDecisionData;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Applies a decision to the earliest unresolved step of an Employee request.
 */
final class WorkflowDecisionAction
{
    use WorkflowDecisionValidationRules;

    /**
     * @throws ValidationException
     */
    public function handle(
        LeaveRequest|ShortLeaveRequest $request,
        WorkflowDecisionData $data,
        User $user,
        ?WorkflowDecisionConstraint $constraint = null,
    ): WorkflowAction {
        Validator::make($data->toArray(), $this->createRules())->validate();

        return DB::transaction(function () use ($request, $data, $user, $constraint): WorkflowAction {
            $request = $this->lockedRequest($request);

            if ($request->status !== WorkflowActionEnum::PENDING->value) {
                throw ValidationException::withMessages([
                    'action' => __('This request has already reached a final status.'),
                ]);
            }

            $workflowAction = $this->nextPendingAction($request, true);

            if (! $workflowAction instanceof WorkflowAction) {
                throw ValidationException::withMessages([
                    'action' => __('This request has no pending workflow action.'),
                ]);
            }

            $this->authorizeConstraint($workflowAction, $constraint);
            $this->authorizeActor($workflowAction, $user);

            $workflowAction->update([
                'action' => $data->action->value,
                'comment' => $data->comment,
                'updated_by' => $user->id,
            ]);

            if ($data->action === WorkflowActionEnum::REJECTED) {
                $request->workflowActions()
                    ->whereKeyNot($workflowAction->id)
                    ->where('action', WorkflowActionEnum::PENDING->value)
                    ->delete();
                $request->update([
                    'status' => WorkflowActionEnum::REJECTED->value,
                    'updated_by' => $user->id,
                ]);

                return $workflowAction->refresh();
            }

            $hasPendingActions = $request->workflowActions()
                ->where('action', WorkflowActionEnum::PENDING->value)
                ->exists();

            if (! $hasPendingActions) {
                $request->update([
                    'status' => WorkflowActionEnum::APPROVED->value,
                    'updated_by' => $user->id,
                ]);
            }

            return $workflowAction->refresh();
        });
    }

    public function canUserDecide(
        LeaveRequest|ShortLeaveRequest $request,
        User $user,
    ): bool {
        if ($request->status !== WorkflowActionEnum::PENDING->value) {
            return false;
        }

        $workflowAction = $this->nextPendingAction($request, false);

        return $workflowAction instanceof WorkflowAction
            && $this->userCanDecide($workflowAction, $user);
    }

    /**
     * @throws ValidationException
     */
    private function authorizeConstraint(
        WorkflowAction $workflowAction,
        ?WorkflowDecisionConstraint $constraint,
    ): void {
        if ($constraint === null || $constraint->matches($workflowAction)) {
            return;
        }

        throw ValidationException::withMessages([
            'action' => __('This workflow action is not available in this workspace.'),
        ]);
    }

    private function lockedRequest(LeaveRequest|ShortLeaveRequest $request): LeaveRequest|ShortLeaveRequest
    {
        $model = $request instanceof LeaveRequest
            ? LeaveRequest::class
            : ShortLeaveRequest::class;

        /** @var LeaveRequest|ShortLeaveRequest $locked */
        $locked = $model::query()
            ->whereKey($request->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        return $locked;
    }

    private function nextPendingAction(
        LeaveRequest|ShortLeaveRequest $request,
        bool $lock,
    ): ?WorkflowAction {
        $query = WorkflowAction::query()
            ->select('workflow_actions.*')
            ->join(
                'workflow_steps',
                'workflow_steps.id',
                '=',
                'workflow_actions.workflow_step_id',
            )
            ->where('workflow_actions.actionable_type', $request->getMorphClass())
            ->where('workflow_actions.actionable_id', $request->getKey())
            ->where('workflow_actions.action', WorkflowActionEnum::PENDING->value)
            ->orderBy('workflow_steps.step_order')
            ->orderBy('workflow_actions.id');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    /**
     * @throws ValidationException
     */
    private function authorizeActor(WorkflowAction $workflowAction, User $user): void
    {
        if ($this->userCanDecide($workflowAction, $user)) {
            return;
        }

        $employee = $user->employee()->first();

        if ($workflowAction->actor_id !== null) {
            if (! $employee instanceof Employee || $employee->id !== $workflowAction->actor_id) {
                throw ValidationException::withMessages([
                    'action' => __('This workflow action is assigned to another employee.'),
                ]);
            }
        }

        if ($workflowAction->role_id === null || ! $user->roles()->whereKey($workflowAction->role_id)->exists()) {
            throw ValidationException::withMessages([
                'action' => __('You are not authorized to decide this workflow action.'),
            ]);
        }
    }

    private function userCanDecide(WorkflowAction $workflowAction, User $user): bool
    {
        $employee = $user->employee()->first();

        if ($workflowAction->actor_id !== null
            && (! $employee instanceof Employee || $employee->id !== $workflowAction->actor_id)) {
            return false;
        }

        return $workflowAction->role_id !== null
            && $user->roles()->whereKey($workflowAction->role_id)->exists();
    }
}
