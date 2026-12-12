<?php

declare(strict_types=1);

use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Lookup\ShortLeaveType;
use App\Models\Lookup\Workflow;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use App\Models\Workflow\WorkflowAction;
use App\Models\Workflow\WorkflowStep;
use App\Notifications\ShortLeave\ShortLeaveRequestDecisionNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->withoutVite();
});

test('guests are redirected from the HR Short Leave request list', function (): void {
    $this->get(route('hr.short-leaves.index'))
        ->assertRedirect(route('login'));
});

test('users without HR permission cannot view HR Short Leave requests', function (): void {
    $employee = Employee::factory()->create();
    $user = User::query()->findOrFail($employee->user_id);

    $this->actingAs($user)
        ->get(route('hr.short-leaves.index'))
        ->assertForbidden();
});

test('authorized HR users receive paginated Short Leave request data and filters', function (): void {
    $employee = Employee::factory()->create();
    $shortLeaveType = ShortLeaveType::factory()->create();
    $shortLeave = ShortLeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'short_leave_type_id' => $shortLeaveType->id,
        'status' => WorkflowActionEnum::PENDING->value,
    ]);

    $this->actingAs(hrShortLeaveUser())
        ->get(route('hr.short-leaves.index', [
            'employee_id' => $employee->id,
            'short_leave_type_id' => $shortLeaveType->id,
            'status' => WorkflowActionEnum::PENDING->value,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/short-leaves/index', false)
            ->where('filters.employeeId', $employee->id)
            ->where('filters.shortLeaveTypeId', $shortLeaveType->id)
            ->where('filters.status', WorkflowActionEnum::PENDING->value)
            ->where('shortLeaveRequests.data.0.id', $shortLeave->id)
            ->where('shortLeaveRequests.meta.total', 1),
        );
});

test('the HR Short Leave list rejects an Organizational Unit that is not a Department', function (): void {
    $college = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::COLLEGE->value,
    ]);

    $this->actingAs(hrShortLeaveUser())
        ->get(route('hr.short-leaves.index', ['department_id' => $college->id]))
        ->assertRedirect()
        ->assertSessionHasErrors('department_id');
});

test('an HR user can view a Short Leave request detail page', function (): void {
    $shortLeave = ShortLeaveRequest::factory()->create();

    $this->actingAs(hrShortLeaveUser())
        ->get(route('hr.short-leaves.show', $shortLeave))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/short-leaves/show', false)
            ->where('shortLeaveRequest.id', $shortLeave->id),
        );
});

test('an eligible HR user can decide the current Short Leave workflow action', function (): void {
    Notification::fake();
    $role = Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web');
    $hrUser = hrShortLeaveDecisionUser($role);
    $step = hrShortLeaveWorkflowStep($role);
    $shortLeave = ShortLeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    hrShortLeaveWorkflowAction($shortLeave, $step, $role, null);
    $employeeUser = $shortLeave->employee()->firstOrFail()->user()->firstOrFail();

    $this->actingAs($hrUser)
        ->patch(route('hr.short-leaves.decision', $shortLeave), [
            'action' => WorkflowActionEnum::APPROVED->value,
            'comment' => 'Approved after review.',
        ])
        ->assertRedirect();

    expect($shortLeave->refresh()->status)->toBe(WorkflowActionEnum::APPROVED->value);
    Notification::assertSentTo($employeeUser, ShortLeaveRequestDecisionNotification::class);
});

test('an HR user receives a truthful partial result when bulk deciding Short Leave requests', function (): void {
    Notification::fake();
    $role = Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web');
    $hrUser = hrShortLeaveDecisionUser($role);
    $otherUser = User::factory()->create();
    $otherEmployee = Employee::factory()->create(['user_id' => $otherUser->id]);
    $step = hrShortLeaveWorkflowStep($role);
    $eligibleShortLeave = ShortLeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    $ineligibleShortLeave = ShortLeaveRequest::factory()->create([
        'status' => WorkflowActionEnum::PENDING->value,
    ]);
    hrShortLeaveWorkflowAction($eligibleShortLeave, $step, $role, null);
    hrShortLeaveWorkflowAction($ineligibleShortLeave, $step, $role, $otherEmployee->id);

    $this->actingAs($hrUser)
        ->patch(route('hr.short-leaves.bulk-decision'), [
            'short_leave_ids' => [$eligibleShortLeave->id, $ineligibleShortLeave->id],
            'action' => WorkflowActionEnum::APPROVED->value,
        ])
        ->assertRedirect();

    expect($eligibleShortLeave->refresh()->status)->toBe(WorkflowActionEnum::APPROVED->value)
        ->and($ineligibleShortLeave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value);
});

function hrShortLeaveUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    return $user;
}

function hrShortLeaveDecisionUser(Role $role): User
{
    $user = hrShortLeaveUser();
    Employee::factory()->create(['user_id' => $user->id]);
    $user->assignRole($role);

    return $user;
}

function hrShortLeaveWorkflowStep(Role $role): WorkflowStep
{
    $workflow = Workflow::factory()->create();

    return WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
}

function hrShortLeaveWorkflowAction(
    ShortLeaveRequest $shortLeave,
    WorkflowStep $step,
    Role $role,
    ?int $actorId,
): WorkflowAction {
    return WorkflowAction::factory()->create([
        'workflow_step_id' => $step->id,
        'actionable_type' => $shortLeave->getMorphClass(),
        'actionable_id' => $shortLeave->id,
        'actor_id' => $actorId,
        'role_id' => $role->id,
        'action' => WorkflowActionEnum::PENDING->value,
    ]);
}
