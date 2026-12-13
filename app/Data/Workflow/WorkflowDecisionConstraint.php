<?php

declare(strict_types=1);

namespace App\Data\Workflow;

use App\Models\Workflow\WorkflowAction;

/**
 * Narrows a workflow decision to a server-owned actor and role boundary.
 */
final readonly class WorkflowDecisionConstraint
{
    public function __construct(
        public int $actorId,
        public int $roleId,
    ) {}

    public function matches(WorkflowAction $workflowAction): bool
    {
        return $workflowAction->actor_id === $this->actorId
            && $workflowAction->role_id === $this->roleId;
    }
}
