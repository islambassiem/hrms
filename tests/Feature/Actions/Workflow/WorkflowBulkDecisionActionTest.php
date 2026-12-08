<?php

declare(strict_types=1);

use App\Actions\Workflow\WorkflowBulkDecisionAction;
use App\Data\Workflow\WorkflowBulkDecisionData;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Workflow;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use Spatie\Permission\Models\Role;

test('it decides eligible Leave requests independently and returns failed request IDs', function (): void {
    $role = Role::findOrCreate('bulk_leave_reviewer', 'web');
    $reviewer = User::factory()->create();
    Employee::factory()->create(['user_id' => $reviewer->id]);
    $reviewer->assignRole($role);
    $otherUser = User::factory()->create();
    $otherEmployee = Employee::factory()->create(['user_id' => $otherUser->id]);
    $workflow = Workflow::factory()->create();
    $step = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
    $eligibleLeave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    $ineligibleLeave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    bulkDecisionAction($eligibleLeave, $step, $role, null);
    bulkDecisionAction($ineligibleLeave, $step, $role, $otherEmployee->id);

    $result = resolve(WorkflowBulkDecisionAction::class)->handle(
        [$eligibleLeave, $ineligibleLeave],
        new WorkflowBulkDecisionData(
            [$eligibleLeave->id, $ineligibleLeave->id],
            WorkflowActionEnum::APPROVED,
            'Approved in the same review batch.',
        ),
        $reviewer,
    );

    expect($result->succeeded)->toHaveCount(1)
        ->and($result->succeeded[0]->id)->toBe($eligibleLeave->id)
        ->and($result->failures)->toHaveKey($ineligibleLeave->id)
        ->and($eligibleLeave->refresh()->status)->toBe(WorkflowActionEnum::APPROVED->value)
        ->and($ineligibleLeave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value);
});

function bulkDecisionAction(
    LeaveRequest $leave,
    WorkflowStep $step,
    Role $role,
    ?int $actorId,
): WorkflowAction {
    return WorkflowAction::factory()->create([
        'workflow_step_id' => $step->id,
        'actionable_type' => $leave->getMorphClass(),
        'actionable_id' => $leave->id,
        'actor_id' => $actorId,
        'role_id' => $role->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);
}
