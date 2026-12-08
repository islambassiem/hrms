<?php

declare(strict_types=1);

namespace App\Actions\Workflow;

use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\Workflow;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Creates the initial pending workflow rows for an Employee-owned request.
 */
final class WorkflowActionPopulationAction
{
    /**
     * @return Collection<int, WorkflowAction>
     *
     * @throws ValidationException
     */
    public function handle(
        Model $actionable,
        Employee $requester,
        Workflow $workflow,
        ?int $currentUserId,
    ): Collection {
        $steps = WorkflowStep::query()
            ->where('workflow_id', $workflow->id)
            ->orderBy('step_order')
            ->orderBy('id')
            ->get();

        if ($steps->isEmpty()) {
            throw ValidationException::withMessages([
                'workflow' => __('The selected request type has no configured approval steps.'),
            ]);
        }

        $departmentHeadRoleId = $this->departmentHeadRoleId();

        return $steps->map(
            fn (WorkflowStep $step): WorkflowAction => WorkflowAction::query()->create([
                'workflow_step_id' => $step->id,
                'actionable_type' => $actionable->getMorphClass(),
                'actionable_id' => $actionable->getKey(),
                'actor_id' => $this->actorId($step, $requester, $departmentHeadRoleId),
                'role_id' => $step->role_id,
                'action' => WorkflowActionEnum::PENDING,
                'comment' => null,
                'created_by' => $currentUserId,
                'updated_by' => $currentUserId,
            ]),
        );
    }

    private function departmentHeadRoleId(): ?int
    {
        $roleId = Role::query()
            ->where('name', RoleEnum::DEPARTMENT_HEAD->value)
            ->where('guard_name', 'web')
            ->value('id');

        return is_int($roleId) ? $roleId : null;
    }

    /**
     * @throws ValidationException
     */
    private function actorId(
        WorkflowStep $step,
        Employee $requester,
        ?int $departmentHeadRoleId,
    ): ?int {
        if ($departmentHeadRoleId === null || $step->role_id !== $departmentHeadRoleId) {
            return null;
        }

        if ($requester->head_id === null) {
            throw ValidationException::withMessages([
                'employee_id' => __('The requesting employee does not have an assigned Department Head.'),
            ]);
        }

        return $requester->head_id;
    }
}
