<?php

declare(strict_types=1);

use App\Actions\Leave\LeaveRequestCreateAction;
use App\Actions\ShortLeave\ShortLeaveRequestCreateAction;
use App\Data\Leave\LeaveRequestData;
use App\Data\ShortLeave\ShortLeaveRequestData;
use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\LeaveType;
use App\Models\Lookup\ShortLeaveType;
use App\Models\Lookup\Workflow;
use App\Models\Workflow\WorkflowStep;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

test('a Leave submission creates pending workflow actions in configured step order', function (): void {
    $departmentHeadRole = workflowRole(RoleEnum::DEPARTMENT_HEAD->value);
    $hrRole = workflowRole(RoleEnum::HR_PERSONNEL->value);
    $workflow = Workflow::factory()->create();
    $firstStep = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $departmentHeadRole->id,
        'step_order' => 1,
    ]);
    $secondStep = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $hrRole->id,
        'step_order' => 2,
    ]);
    $departmentHead = Employee::factory()->create();
    $employee = Employee::factory()->create(['head_id' => $departmentHead->id]);
    $leaveType = LeaveType::factory()->create(['workflow_id' => $workflow->id]);

    $leave = resolve(LeaveRequestCreateAction::class)->handle(
        new LeaveRequestData(
            $leaveType->id,
            $employee->id,
            CarbonImmutable::parse('2026-12-10'),
            CarbonImmutable::parse('2026-12-12'),
        ),
    );

    $actions = $leave->workflowActions()
        ->orderBy('workflow_step_id')
        ->get();

    expect($actions)->toHaveCount(2)
        ->and($actions->pluck('workflow_step_id')->all())
        ->toContain($firstStep->id, $secondStep->id)
        ->and($actions->every(fn ($action): bool => $action->action === WorkflowActionEnum::PENDING))
        ->toBeTrue();

    $firstAction = $actions->firstWhere('workflow_step_id', $firstStep->id);
    $secondAction = $actions->firstWhere('workflow_step_id', $secondStep->id);

    expect($firstAction?->actor_id)->toBe($departmentHead->id)
        ->and($firstAction?->role_id)->toBe($departmentHeadRole->id)
        ->and($secondAction?->actor_id)->toBeNull()
        ->and($secondAction?->role_id)->toBe($hrRole->id);
});

test('a Short Leave submission uses the same configured workflow population', function (): void {
    $role = workflowRole(RoleEnum::HR_PERSONNEL->value);
    $workflow = Workflow::factory()->create();
    $step = WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);
    $employee = Employee::factory()->create();
    $shortLeaveType = ShortLeaveType::factory()->create([
        'workflow_id' => $workflow->id,
    ]);

    $shortLeave = resolve(ShortLeaveRequestCreateAction::class)->handle(
        new ShortLeaveRequestData(
            $employee->id,
            $shortLeaveType->id,
            CarbonImmutable::parse('2026-12-10'),
            '09:00:00',
            '11:00:00',
        ),
    );

    $action = $shortLeave->workflowActions()->sole();

    expect($action->workflow_step_id)->toBe($step->id)
        ->and($action->role_id)->toBe($role->id)
        ->and($action->actor_id)->toBeNull()
        ->and($action->action)->toBe(WorkflowActionEnum::PENDING);
});

test('a request submission rolls back when the configured workflow has no steps', function (): void {
    $workflow = Workflow::factory()->create();
    $employee = Employee::factory()->create();
    $leaveType = LeaveType::factory()->create(['workflow_id' => $workflow->id]);

    expect(fn () => resolve(LeaveRequestCreateAction::class)->handle(
        new LeaveRequestData(
            $leaveType->id,
            $employee->id,
            CarbonImmutable::parse('2026-12-10'),
            CarbonImmutable::parse('2026-12-12'),
        ),
    ))->toThrow(ValidationException::class);

    $this->assertDatabaseMissing('leave_requests', [
        'employee_id' => $employee->id,
        'leave_type_id' => $leaveType->id,
        'start_date' => '2026-12-10',
    ]);
});

test('a Department Head step rejects a requester who has no assigned Head', function (): void {
    $departmentHeadRole = workflowRole(RoleEnum::DEPARTMENT_HEAD->value);
    $workflow = Workflow::factory()->create();
    WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $departmentHeadRole->id,
        'step_order' => 1,
    ]);
    $employee = Employee::factory()->create(['head_id' => null]);
    $leaveType = LeaveType::factory()->create(['workflow_id' => $workflow->id]);

    expect(fn () => resolve(LeaveRequestCreateAction::class)->handle(
        new LeaveRequestData(
            $leaveType->id,
            $employee->id,
            CarbonImmutable::parse('2026-12-10'),
            CarbonImmutable::parse('2026-12-12'),
        ),
    ))->toThrow(ValidationException::class);
});

function workflowRole(string $name): Role
{
    return Role::findOrCreate($name, 'web');
}
