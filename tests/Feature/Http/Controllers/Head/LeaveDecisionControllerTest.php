<?php

declare(strict_types=1);

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\Workflow;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use App\Notifications\Leave\LeaveRequestDecisionNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->withoutVite();
});

test('guests cannot decide a Department Head Leave action', function (): void {
    $leave = LeaveRequest::factory()->create();

    $this->patch(route('head.leaves.decision', $leave), [
        'action' => WorkflowActionEnum::APPROVED->value,
    ])->assertRedirect(route('login'));
});

test('a user without Head permission cannot decide a Department Head Leave action', function (): void {
    $leave = LeaveRequest::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('head.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertForbidden();
});

test('a Head without an Employee profile cannot decide a Leave action', function (): void {
    $leave = LeaveRequest::factory()->create();
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HEAD_PAGE->value, 'web'));

    $this->actingAs($user)
        ->patch(route('head.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertForbidden();
});

test('the assigned Department Head approves the first Leave step and hands it to HR', function (): void {
    Notification::fake();
    [$departmentHeadRole, $hrRole] = departmentHeadLeaveRoles();
    [$headUser, $head] = departmentHeadLeaveUser($departmentHeadRole);
    [$hrUser] = departmentHeadLeaveUser($hrRole, PermissionEnum::HR_PAGE);
    [$leave, $headAction, $hrAction] = departmentHeadLeaveWorkflow(
        $head,
        $departmentHeadRole,
        $hrRole,
    );
    $employeeUser = $leave->employee()->firstOrFail()->user()->firstOrFail();

    $this->actingAs($headUser)
        ->patch(route('head.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
            'comment' => 'Approved by the Department Head.',
        ])
        ->assertRedirect();

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::APPROVED)
        ->and($leave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value)
        ->and($hrAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);

    Notification::assertNothingSent();

    $this->actingAs($hrUser)
        ->get(route('hr.leaves.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('leaveRequests.data.0.id', $leave->id)
            ->where('leaveRequests.data.0.canDecide', true),
        );

    Notification::assertNothingSentTo($employeeUser);
});

test('the assigned Department Head rejection ends the Leave workflow and notifies the employee', function (): void {
    Notification::fake();
    [$departmentHeadRole, $hrRole] = departmentHeadLeaveRoles();
    [$headUser, $head] = departmentHeadLeaveUser($departmentHeadRole);
    [$leave, $headAction, $hrAction] = departmentHeadLeaveWorkflow(
        $head,
        $departmentHeadRole,
        $hrRole,
    );
    $employeeUser = $leave->employee()->firstOrFail()->user()->firstOrFail();

    $this->actingAs($headUser)
        ->patch(route('head.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::REJECTED->value,
            'comment' => 'Insufficient coverage for the requested period.',
        ])
        ->assertRedirect();

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::REJECTED)
        ->and($leave->refresh()->status)->toBe(WorkflowActionEnum::REJECTED->value)
        ->and(WorkflowAction::query()->whereKey($hrAction->id)->exists())->toBeFalse();

    Notification::assertSentTo($employeeUser, LeaveRequestDecisionNotification::class);
});

test('a Department Head without the Department Head role cannot decide an assigned action', function (): void {
    [$departmentHeadRole, $hrRole] = departmentHeadLeaveRoles();
    [$headUser, $head] = departmentHeadLeaveUser(null);
    [$leave, $headAction] = departmentHeadLeaveWorkflow($head, $departmentHeadRole, $hrRole);

    $this->actingAs($headUser)
        ->from(route('head.leaves.index'))
        ->patch(route('head.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect(route('head.leaves.index'))
        ->assertSessionHasErrors('action');

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);
});

test('another Department Head cannot decide an action assigned to the original Head', function (): void {
    [$departmentHeadRole, $hrRole] = departmentHeadLeaveRoles();
    [, $assignedHead] = departmentHeadLeaveUser($departmentHeadRole);
    [$otherHeadUser] = departmentHeadLeaveUser($departmentHeadRole);
    [$leave, $headAction] = departmentHeadLeaveWorkflow(
        $assignedHead,
        $departmentHeadRole,
        $hrRole,
    );

    $this->actingAs($otherHeadUser)
        ->from(route('head.leaves.index'))
        ->patch(route('head.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect(route('head.leaves.index'))
        ->assertSessionHasErrors('action');

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);
});

test('the Head endpoint cannot decide the later HR action even for a user who has both roles', function (): void {
    [$departmentHeadRole, $hrRole] = departmentHeadLeaveRoles();
    [$headUser, $head] = departmentHeadLeaveUser($departmentHeadRole);
    $headUser->assignRole($hrRole);
    [$leave, $headAction, $hrAction] = departmentHeadLeaveWorkflow(
        $head,
        $departmentHeadRole,
        $hrRole,
    );
    $headAction->update(['action' => WorkflowActionEnum::APPROVED->value]);

    $this->actingAs($headUser)
        ->from(route('head.leaves.index'))
        ->patch(route('head.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect(route('head.leaves.index'))
        ->assertSessionHasErrors('action');

    expect($leave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value)
        ->and($hrAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);
});

test('the Head decision endpoint validates the decision value and final request status', function (): void {
    [$departmentHeadRole, $hrRole] = departmentHeadLeaveRoles();
    [$headUser, $head] = departmentHeadLeaveUser($departmentHeadRole);
    [$leave, $headAction] = departmentHeadLeaveWorkflow($head, $departmentHeadRole, $hrRole);

    $this->actingAs($headUser)
        ->from(route('head.leaves.index'))
        ->patch(route('head.leaves.decision', $leave), ['action' => 'pending'])
        ->assertRedirect(route('head.leaves.index'))
        ->assertSessionHasErrors('action');

    $leave->update(['status' => WorkflowActionEnum::APPROVED->value]);

    $this->actingAs($headUser)
        ->from(route('head.leaves.index'))
        ->patch(route('head.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect(route('head.leaves.index'))
        ->assertSessionHasErrors('action');

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);
});

/** @return array{0: Role, 1: Role} */
function departmentHeadLeaveRoles(): array
{
    return [
        Role::findOrCreate(RoleEnum::DEPARTMENT_HEAD->value, 'web'),
        Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web'),
    ];
}

/** @return array{0: User, 1: Employee} */
function departmentHeadLeaveUser(?Role $role, PermissionEnum $permission = PermissionEnum::HEAD_PAGE): array
{
    $head = Employee::factory()->create();
    $user = User::query()->findOrFail($head->user_id);
    $user->givePermissionTo(Permission::findOrCreate($permission->value, 'web'));

    if ($role instanceof Role) {
        $user->assignRole($role);
    }

    return [$user, $head];
}

/** @return array{0: LeaveRequest, 1: WorkflowAction, 2: WorkflowAction} */
function departmentHeadLeaveWorkflow(
    Employee $head,
    Role $departmentHeadRole,
    Role $hrRole,
): array {
    $requester = Employee::factory()->create(['head_id' => $head->id]);
    $leave = LeaveRequest::factory()->create([
        'employee_id' => $requester->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    $workflow = Workflow::factory()->create();
    $headStep = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $departmentHeadRole->id,
        'step_order' => 1,
    ]);
    $hrStep = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $hrRole->id,
        'step_order' => 2,
    ]);
    $headAction = WorkflowAction::factory()->create([
        'workflow_step_id' => $headStep->id,
        'actionable_type' => $leave->getMorphClass(),
        'actionable_id' => $leave->id,
        'actor_id' => $head->id,
        'role_id' => $departmentHeadRole->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);
    $hrAction = WorkflowAction::factory()->create([
        'workflow_step_id' => $hrStep->id,
        'actionable_type' => $leave->getMorphClass(),
        'actionable_id' => $leave->id,
        'actor_id' => null,
        'role_id' => $hrRole->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);

    return [$leave, $headAction, $hrAction];
}
