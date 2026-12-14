<?php

declare(strict_types=1);

use App\Actions\ShortLeave\ShortLeaveRequestCreateAction;
use App\Actions\Workflow\WorkflowDecisionAction;
use App\Data\ShortLeave\ShortLeaveRequestData;
use App\Data\Workflow\WorkflowDecisionData;
use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\LeaveType;
use App\Models\Lookup\ShortLeaveType;
use App\Models\Lookup\Workflow;
use App\Models\User;
use App\Models\Workflow\WorkflowStep;
use Carbon\CarbonImmutable;
use Database\Seeders\LeaveTypeSeeder;
use Database\Seeders\ShortLeaveTypeSeeder;
use Database\Seeders\WorkflowSeeder;
use Database\Seeders\WorkflowStepSeeder;
use Spatie\Permission\Models\Role;

test('the development seed configuration maps Leave and Short Leave types to separate Department Head then HR approval workflows', function (): void {
    $departmentHeadRole = Role::findOrCreate(RoleEnum::DEPARTMENT_HEAD->value, 'web');
    $hrRole = Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web');

    seedWorkflowConfiguration();
    resolve(ShortLeaveTypeSeeder::class)->run();

    $leaveWorkflow = Workflow::query()
        ->where('code', WorkflowSeeder::LEAVE_APPROVAL_CODE)
        ->sole();
    $shortLeaveWorkflow = Workflow::query()
        ->where('code', WorkflowSeeder::SHORT_LEAVE_APPROVAL_CODE)
        ->sole();

    expect($leaveWorkflow->id)->not->toBe($shortLeaveWorkflow->id)
        ->and(LeaveType::query()->count())->toBe(5)
        ->and(LeaveType::query()->where('workflow_id', $leaveWorkflow->id)->count())->toBe(5)
        ->and(ShortLeaveType::query()->count())->toBe(3)
        ->and(ShortLeaveType::query()->where('workflow_id', $shortLeaveWorkflow->id)->count())->toBe(3)
        ->and(ShortLeaveType::query()->orderBy('sort_order')->get(['name_en', 'code', 'workflow_id'])->map(
            fn (ShortLeaveType $shortLeaveType): array => [
                'name_en' => $shortLeaveType->name_en,
                'code' => $shortLeaveType->code,
                'workflow_id' => $shortLeaveType->workflow_id,
            ],
        )->all())->toBe([
            [
                'name_en' => 'Personal / Urgent Errand',
                'code' => 'personal_urgent_errand',
                'workflow_id' => $shortLeaveWorkflow->id,
            ],
            [
                'name_en' => 'Medical Appointment',
                'code' => 'medical_appointment',
                'workflow_id' => $shortLeaveWorkflow->id,
            ],
            [
                'name_en' => 'Official Appointment',
                'code' => 'official_appointment',
                'workflow_id' => $shortLeaveWorkflow->id,
            ],
        ])
        ->and(WorkflowStep::query()->where('workflow_id', $leaveWorkflow->id)->count())->toBe(2)
        ->and(WorkflowStep::query()->where('workflow_id', $shortLeaveWorkflow->id)->count())->toBe(2)
        ->and(WorkflowStep::query()->where('workflow_id', $shortLeaveWorkflow->id)->orderBy('step_order')->pluck('role_id')->all())
        ->toBe([$departmentHeadRole->id, $hrRole->id])
        ->and(Role::query()->count())->toBe(2);
});

test('a Short Leave using the development seed configuration advances from its assigned Department Head to HR Personnel', function (): void {
    $departmentHeadRole = Role::findOrCreate(RoleEnum::DEPARTMENT_HEAD->value, 'web');
    $hrRole = Role::findOrCreate(RoleEnum::HR_PERSONNEL->value, 'web');
    $departmentHeadUser = User::factory()->create();
    $departmentHead = Employee::factory()->create(['user_id' => $departmentHeadUser->id]);
    $departmentHeadUser->assignRole($departmentHeadRole);
    $hrUser = User::factory()->create();
    Employee::factory()->create(['user_id' => $hrUser->id]);
    $hrUser->assignRole($hrRole);

    seedWorkflowConfiguration();

    $shortLeaveType = ShortLeaveType::query()->firstOrFail();
    $requester = Employee::factory()->create(['head_id' => $departmentHead->id]);
    $shortLeave = resolve(ShortLeaveRequestCreateAction::class)->handle(
        new ShortLeaveRequestData(
            $requester->id,
            $shortLeaveType->id,
            CarbonImmutable::parse('2026-12-12'),
            '09:00:00',
            '11:00:00',
        ),
    );
    $workflowDecision = resolve(WorkflowDecisionAction::class);

    expect($shortLeave->workflowActions()->count())->toBe(2)
        ->and($workflowDecision->canUserDecide($shortLeave, $departmentHeadUser))->toBeTrue()
        ->and($workflowDecision->canUserDecide($shortLeave, $hrUser))->toBeFalse();

    $workflowDecision->handle(
        $shortLeave,
        new WorkflowDecisionData(WorkflowActionEnum::APPROVED),
        $departmentHeadUser,
    );

    expect($shortLeave->refresh()->status)->toBe(WorkflowActionEnum::PENDING->value)
        ->and($workflowDecision->canUserDecide($shortLeave, $hrUser))->toBeTrue();

    $workflowDecision->handle(
        $shortLeave,
        new WorkflowDecisionData(WorkflowActionEnum::APPROVED),
        $hrUser,
    );

    expect($shortLeave->refresh()->status)->toBe(WorkflowActionEnum::APPROVED->value);
});

function seedWorkflowConfiguration(): void
{
    resolve(WorkflowSeeder::class)->run();
    resolve(WorkflowStepSeeder::class)->run();
    resolve(LeaveTypeSeeder::class)->run();
    resolve(ShortLeaveTypeSeeder::class)->run();
}
