<?php

declare(strict_types=1);

use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\LeaveType;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Lookup\Workflow;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use App\Notifications\Leave\LeaveRequestDecisionNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->withoutVite();
});

test('guests are redirected from the HR Leave request list', function (): void {
    $this->get(route('hr.leaves.index'))
        ->assertRedirect(route('login'));
});

test('users without HR permission cannot view HR Leave requests', function (): void {
    $employee = Employee::factory()->create();
    $user = User::query()->findOrFail($employee->user_id);

    $this->actingAs($user)
        ->get(route('hr.leaves.index'))
        ->assertForbidden();
});

test('authorized HR users receive paginated Leave request data and filters', function (): void {
    $employee = Employee::factory()->create();
    $leaveType = LeaveType::factory()->create();
    $leave = LeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    $hrUser = hrLeaveUser();

    $this->actingAs($hrUser)
        ->get(route('hr.leaves.index', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'status' => WorkflowActionEnum::PENDING->value,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/leaves/index', false)
            ->where('filters.employeeId', $employee->id)
            ->where('filters.leaveTypeId', $leaveType->id)
            ->where('filters.status', WorkflowActionEnum::PENDING->value)
            ->where('leaveRequests.data.0.id', $leave->id)
            ->where('leaveRequests.meta.total', 1),
        );
});

test('the HR Leave list rejects an Organizational Unit that is not a Department', function (): void {
    $college = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::COLLEGE->value,
    ]);

    $this->actingAs(hrLeaveUser())
        ->get(route('hr.leaves.index', ['department_id' => $college->id]))
        ->assertRedirect()
        ->assertSessionHasErrors('department_id');
});

test('an HR user can view a Leave request detail page', function (): void {
    $leave = LeaveRequest::factory()->create();

    $this->actingAs(hrLeaveUser())
        ->get(route('hr.leaves.show', $leave))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/leaves/show', false)
            ->where('leaveRequest.id', $leave->id),
        );
});

test('the HR Leave list marks only the next role-eligible workflow action as selectable', function (): void {
    $role = Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web');
    $hrUser = hrLeaveDecisionUser($role);
    $workflow = Workflow::factory()->create();
    $step = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
    $leave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    WorkflowAction::factory()->create([
        'workflow_step_id' => $step->id,
        'actionable_type' => $leave->getMorphClass(),
        'actionable_id' => $leave->id,
        'actor_id' => null,
        'role_id' => $role->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);

    $this->actingAs($hrUser)
        ->get(route('hr.leaves.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->where('leaveRequests.data.0.id', $leave->id)
            ->where('leaveRequests.data.0.canDecide', true),
        );
});

test('an eligible HR user can decide the current Leave workflow action', function (): void {
    Notification::fake();
    $role = Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web');
    $hrUser = hrLeaveDecisionUser($role);
    $workflow = Workflow::factory()->create();
    $step = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
    $leave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    WorkflowAction::factory()->create([
        'workflow_step_id' => $step->id,
        'actionable_type' => $leave->getMorphClass(),
        'actionable_id' => $leave->id,
        'actor_id' => null,
        'role_id' => $role->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);

    $employeeUser = $leave->employee()->firstOrFail()->user()->firstOrFail();

    $this->actingAs($hrUser)
        ->patch(route('hr.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
            'comment' => 'Approved after review.',
        ])
        ->assertRedirect();

    expect($leave->refresh()->status)->toBe(WorkflowActionEnum::APPROVED->value);
    Notification::assertSentTo($employeeUser, LeaveRequestDecisionNotification::class);
});

test('an HR user without the current workflow role cannot decide a Leave request', function (): void {
    $role = Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web');
    $differentRole = Role::findOrCreate('different_leave_reviewer', 'web');
    $hrUser = hrLeaveDecisionUser($role);
    $workflow = Workflow::factory()->create();
    $step = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $differentRole->id,
        'step_order' => 1,
    ]);
    $leave = LeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    WorkflowAction::factory()->create([
        'workflow_step_id' => $step->id,
        'actionable_type' => $leave->getMorphClass(),
        'actionable_id' => $leave->id,
        'actor_id' => null,
        'role_id' => $differentRole->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);

    $this->actingAs($hrUser)
        ->patch(route('hr.leaves.decision', $leave), [
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertSessionHasErrors('action');

    expect($leave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value);
});

test('an HR user receives a truthful partial result when bulk deciding Leave requests', function (): void {
    Notification::fake();
    $role = Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web');
    $hrUser = hrLeaveDecisionUser($role);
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
    WorkflowAction::factory()->create([
        'workflow_step_id' => $step->id,
        'actionable_type' => $eligibleLeave->getMorphClass(),
        'actionable_id' => $eligibleLeave->id,
        'actor_id' => null,
        'role_id' => $role->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);
    WorkflowAction::factory()->create([
        'workflow_step_id' => $step->id,
        'actionable_type' => $ineligibleLeave->getMorphClass(),
        'actionable_id' => $ineligibleLeave->id,
        'actor_id' => $otherEmployee->id,
        'role_id' => $role->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);

    $this->actingAs($hrUser)
        ->patch(route('hr.leaves.bulk-decision'), [
            'leave_ids' => [$eligibleLeave->id, $ineligibleLeave->id],
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect();

    expect($eligibleLeave->refresh()->status)->toBe(WorkflowActionEnum::APPROVED->value)
        ->and($ineligibleLeave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value);
});

test('the HR bulk decision endpoint requires at least one Leave request', function (): void {
    $this->actingAs(hrLeaveUser())
        ->patch(route('hr.leaves.bulk-decision'), [
            'leave_ids' => [],
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertSessionHasErrors('leave_ids');
});

function hrLeaveUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    return $user;
}

function hrLeaveDecisionUser(Role $role): User
{
    $user = User::factory()->create();
    Employee::factory()->create(['user_id' => $user->id]);
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));
    $user->assignRole($role);

    return $user;
}
