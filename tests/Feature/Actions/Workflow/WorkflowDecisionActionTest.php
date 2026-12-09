<?php

declare(strict_types=1);

use App\Actions\Workflow\WorkflowDecisionAction;
use App\Data\Workflow\WorkflowDecisionData;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Workflow;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

test('it approves workflow steps in order and approves the Leave after the final step', function (): void {
    $role = decisionRole('leave_reviewer');
    $reviewer = decisionReviewer($role);
    $workflow = Workflow::factory()->create();
    $firstStep = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
    $secondStep = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 2,
    ]);
    $leave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    $firstAction = decisionAction($leave, $firstStep, $role);
    $secondAction = decisionAction($leave, $secondStep, $role);

    resolve(WorkflowDecisionAction::class)->handle(
        $leave,
        new WorkflowDecisionData(WorkflowActionEnum::APPROVED, 'First review complete.'),
        $reviewer,
    );

    expect($firstAction->refresh()->action)->toBe(WorkflowActionEnum::APPROVED)
        ->and($firstAction->comment)->toBe('First review complete.')
        ->and($secondAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING)
        ->and($leave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value);

    resolve(WorkflowDecisionAction::class)->handle(
        $leave,
        new WorkflowDecisionData(WorkflowActionEnum::APPROVED),
        $reviewer,
    );

    expect($secondAction->refresh()->action)->toBe(WorkflowActionEnum::APPROVED)
        ->and($leave->refresh()->status)->toBe(WorkflowActionEnum::APPROVED->value);
});

test('it rejects the request and removes remaining pending workflow actions', function (): void {
    $role = decisionRole('leave_reviewer');
    $reviewer = decisionReviewer($role);
    $workflow = Workflow::factory()->create();
    $firstStep = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
    $secondStep = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 2,
    ]);
    $leave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    $firstAction = decisionAction($leave, $firstStep, $role);
    $secondAction = decisionAction($leave, $secondStep, $role);

    resolve(WorkflowDecisionAction::class)->handle(
        $leave,
        new WorkflowDecisionData(WorkflowActionEnum::REJECTED, 'Supporting evidence is incomplete.'),
        $reviewer,
    );

    expect($firstAction->refresh()->action)->toBe(WorkflowActionEnum::REJECTED)
        ->and($leave->refresh()->status)->toBe(WorkflowActionEnum::REJECTED->value);

    $this->assertDatabaseMissing('workflow_actions', ['id' => $secondAction->id]);
});

test('it rejects a decision by an employee other than the assigned actor', function (): void {
    $role = decisionRole('leave_reviewer');
    $assignedReviewer = decisionReviewer($role);
    $otherReviewer = decisionReviewer($role);
    $workflow = Workflow::factory()->create();
    $step = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
    $leave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    decisionAction($leave, $step, $role, $assignedReviewer->employee->id);

    expect(fn () => resolve(WorkflowDecisionAction::class)->handle(
        $leave,
        new WorkflowDecisionData(WorkflowActionEnum::APPROVED),
        $otherReviewer,
    ))->toThrow(ValidationException::class);
});

test('it rejects a decision when the user does not have the workflow role', function (): void {
    $role = decisionRole('leave_reviewer');
    $unauthorizedUser = User::factory()->create();
    $workflow = Workflow::factory()->create();
    $step = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
    $leave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    decisionAction($leave, $step, $role);

    expect(fn () => resolve(WorkflowDecisionAction::class)->handle(
        $leave,
        new WorkflowDecisionData(WorkflowActionEnum::APPROVED),
        $unauthorizedUser,
    ))->toThrow(ValidationException::class);
});

function decisionRole(string $name): Role
{
    return Role::findOrCreate($name, 'web');
}

function decisionReviewer(Role $role): User
{
    $user = User::factory()->create();
    Employee::factory()->create(['user_id' => $user->id]);
    $user->assignRole($role);

    return $user->refresh();
}

function decisionAction(
    LeaveRequest $leave,
    WorkflowStep $step,
    Role $role,
    ?int $actorId = null,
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
