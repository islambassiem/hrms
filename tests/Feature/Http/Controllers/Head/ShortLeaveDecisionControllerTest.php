<?php

declare(strict_types=1);

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\Workflow;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use App\Notifications\ShortLeave\ShortLeaveRequestDecisionNotification;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->withoutVite();
});

test('guests cannot decide a Department Head Short Leave action', function (): void {
    $shortLeave = ShortLeaveRequest::factory()->create();

    $this->patch(route('head.short-leaves.decision', $shortLeave), [
        'action' => WorkflowActionEnum::APPROVED->value,
    ])->assertRedirect(route('login'));
});

test('a user without Head permission cannot decide a Department Head Short Leave action', function (): void {
    $shortLeave = ShortLeaveRequest::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('head.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertForbidden();
});

test('a Head without an Employee profile cannot decide a Short Leave action', function (): void {
    $shortLeave = ShortLeaveRequest::factory()->create();
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HEAD_PAGE->value, 'web'));

    $this->actingAs($user)
        ->patch(route('head.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertForbidden();
});

test('the assigned Department Head approves the first Short Leave step and hands it to HR', function (): void {
    Notification::fake();
    [$departmentHeadRole, $hrRole] = departmentHeadShortLeaveRoles();
    [$headUser, $head] = departmentHeadShortLeaveUser($departmentHeadRole);
    [$hrUser] = departmentHeadShortLeaveUser($hrRole, PermissionEnum::HR_PAGE);
    [$shortLeave, $headAction, $hrAction] = departmentHeadShortLeaveWorkflow(
        $head,
        $departmentHeadRole,
        $hrRole,
    );
    $employeeUser = $shortLeave->employee()->firstOrFail()->user()->firstOrFail();

    $this->actingAs($headUser)
        ->patch(route('head.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::APPROVED->value,
            'comment' => 'Approved by the Department Head.',
        ])
        ->assertRedirect();

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::APPROVED)
        ->and($shortLeave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value)
        ->and($hrAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);

    Notification::assertNothingSent();

    $this->actingAs($hrUser)
        ->get(route('hr.short-leaves.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('shortLeaveRequests.data.0.id', $shortLeave->id)
            ->where('shortLeaveRequests.data.0.canDecide', true),
        );

    Notification::assertNothingSentTo($employeeUser);
});

test('the assigned Department Head rejection ends the Short Leave workflow and notifies the employee', function (): void {
    Notification::fake();
    [$departmentHeadRole, $hrRole] = departmentHeadShortLeaveRoles();
    [$headUser, $head] = departmentHeadShortLeaveUser($departmentHeadRole);
    [$shortLeave, $headAction, $hrAction] = departmentHeadShortLeaveWorkflow(
        $head,
        $departmentHeadRole,
        $hrRole,
    );
    $employeeUser = $shortLeave->employee()->firstOrFail()->user()->firstOrFail();

    $this->actingAs($headUser)
        ->patch(route('head.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::REJECTED->value,
            'comment' => 'Insufficient coverage for the requested period.',
        ])
        ->assertRedirect();

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::REJECTED)
        ->and($shortLeave->refresh()->status)->toBe(WorkflowActionEnum::REJECTED->value)
        ->and(WorkflowAction::query()->whereKey($hrAction->id)->exists())->toBeFalse();

    Notification::assertSentTo($employeeUser, ShortLeaveRequestDecisionNotification::class);
});

test('a Department Head without the Department Head role cannot decide an assigned action', function (): void {
    [$departmentHeadRole, $hrRole] = departmentHeadShortLeaveRoles();
    [$headUser, $head] = departmentHeadShortLeaveUser(null);
    [$shortLeave, $headAction] = departmentHeadShortLeaveWorkflow($head, $departmentHeadRole, $hrRole);

    $this->actingAs($headUser)
        ->from(route('head.short-leaves.index'))
        ->patch(route('head.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect(route('head.short-leaves.index'))
        ->assertSessionHasErrors('action');

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);
});

test('another Department Head cannot decide an action assigned to the original Head', function (): void {
    [$departmentHeadRole, $hrRole] = departmentHeadShortLeaveRoles();
    [, $assignedHead] = departmentHeadShortLeaveUser($departmentHeadRole);
    [$otherHeadUser] = departmentHeadShortLeaveUser($departmentHeadRole);
    [$shortLeave, $headAction] = departmentHeadShortLeaveWorkflow(
        $assignedHead,
        $departmentHeadRole,
        $hrRole,
    );

    $this->actingAs($otherHeadUser)
        ->from(route('head.short-leaves.index'))
        ->patch(route('head.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect(route('head.short-leaves.index'))
        ->assertSessionHasErrors('action');

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);
});

test('the Head endpoint cannot decide the later HR action even for a user who has both roles', function (): void {
    [$departmentHeadRole, $hrRole] = departmentHeadShortLeaveRoles();
    [$headUser, $head] = departmentHeadShortLeaveUser($departmentHeadRole);
    $headUser->assignRole($hrRole);
    [$shortLeave, $headAction, $hrAction] = departmentHeadShortLeaveWorkflow(
        $head,
        $departmentHeadRole,
        $hrRole,
    );
    $headAction->update(['action' => WorkflowActionEnum::APPROVED->value]);

    $this->actingAs($headUser)
        ->from(route('head.short-leaves.index'))
        ->patch(route('head.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect(route('head.short-leaves.index'))
        ->assertSessionHasErrors('action');

    expect($shortLeave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value)
        ->and($hrAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);
});

test('the Head decision endpoint validates the decision value and final request status', function (): void {
    [$departmentHeadRole, $hrRole] = departmentHeadShortLeaveRoles();
    [$headUser, $head] = departmentHeadShortLeaveUser($departmentHeadRole);
    [$shortLeave, $headAction] = departmentHeadShortLeaveWorkflow($head, $departmentHeadRole, $hrRole);

    $this->actingAs($headUser)
        ->from(route('head.short-leaves.index'))
        ->patch(route('head.short-leaves.decision', $shortLeave), ['action' => 'pending'])
        ->assertRedirect(route('head.short-leaves.index'))
        ->assertSessionHasErrors('action');

    $shortLeave->update(['status' => WorkflowActionEnum::APPROVED->value]);

    $this->actingAs($headUser)
        ->from(route('head.short-leaves.index'))
        ->patch(route('head.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect(route('head.short-leaves.index'))
        ->assertSessionHasErrors('action');

    expect($headAction->refresh()->action)->toBe(WorkflowActionEnum::PENDING);
});

/** @return array{0: Role, 1: Role} */
function departmentHeadShortLeaveRoles(): array
{
    return [
        Role::findOrCreate(RoleEnum::DEPARTMENT_HEAD->value, 'web'),
        Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web'),
    ];
}

/** @return array{0: User, 1: Employee} */
function departmentHeadShortLeaveUser(?Role $role, PermissionEnum $permission = PermissionEnum::HEAD_PAGE): array
{
    $head = Employee::factory()->create();
    $user = User::query()->findOrFail($head->user_id);
    $user->givePermissionTo(Permission::findOrCreate($permission->value, 'web'));

    if ($role instanceof Role) {
        $user->assignRole($role);
    }

    return [$user, $head];
}

/** @return array{0: ShortLeaveRequest, 1: WorkflowAction, 2: WorkflowAction} */
function departmentHeadShortLeaveWorkflow(
    Employee $head,
    Role $departmentHeadRole,
    Role $hrRole,
): array {
    $requester = Employee::factory()->create(['head_id' => $head->id]);
    $shortLeave = ShortLeaveRequest::factory()->create([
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
        'actionable_type' => $shortLeave->getMorphClass(),
        'actionable_id' => $shortLeave->id,
        'actor_id' => $head->id,
        'role_id' => $departmentHeadRole->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);
    $hrAction = WorkflowAction::factory()->create([
        'workflow_step_id' => $hrStep->id,
        'actionable_type' => $shortLeave->getMorphClass(),
        'actionable_id' => $shortLeave->id,
        'actor_id' => null,
        'role_id' => $hrRole->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);

    return [$shortLeave, $headAction, $hrAction];
}
