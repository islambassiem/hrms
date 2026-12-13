<?php

declare(strict_types=1);

use App\Actions\ShortLeave\ShortLeaveRequestCreateAction;
use App\Actions\ShortLeave\ShortLeaveRequestUpdateAction;
use App\Data\ShortLeave\ShortLeaveRequestData;
use App\Enums\WorkflowActionEnum;
use App\Exceptions\CannotUpdateRecord;
use App\Models\Employee\Employee;
use App\Models\Lookup\ShortLeaveType;
use App\Models\Lookup\Workflow;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use App\Models\Workflow\WorkflowStep;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

function shortLeaveTypeWithWorkflowStep(): ShortLeaveType
{
    $workflow = Workflow::factory()->create();
    $role = Role::findOrCreate('short_leave_test_reviewer', 'web');
    WorkflowStep::factory()->create([
        'workflow_id' => $workflow->id,
        'role_id' => $role->id,
        'step_order' => 1,
    ]);

    return ShortLeaveType::factory()->create(['workflow_id' => $workflow->id]);
}

it('creates and updates a short leave request', function (): void {
    $employee = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();
    $type = shortLeaveTypeWithWorkflowStep();
    $request = (new ShortLeaveRequestCreateAction)->handle(
        new ShortLeaveRequestData($employee->id, $type->id, CarbonImmutable::parse('2026-10-01'), '09:00:00', '11:00:00')
    );
    $updated = (new ShortLeaveRequestUpdateAction)->handle(
        $request,
        new ShortLeaveRequestData($otherEmployee->id, $type->id, CarbonImmutable::parse('2026-10-01'), '10:00:00', '12:00:00', 'approved')
    );

    expect($request)->toBeInstanceOf(ShortLeaveRequest::class)
        ->and($updated)->toBeInstanceOf(ShortLeaveRequest::class)
        ->and($updated->employee_id)->toBe($employee->id)
        ->and($updated->status)->toBe('pending');
});

it('rejects an invalid short leave time range', function (): void {
    $employee = Employee::factory()->create();
    $type = shortLeaveTypeWithWorkflowStep();
    (new ShortLeaveRequestCreateAction)->handle(
        new ShortLeaveRequestData($employee->id, $type->id, CarbonImmutable::parse('2026-10-01'), '11:00:00', '09:00:00')
    );
})->throws(ValidationException::class);

it('does not update a short leave request after it is no longer pending', function (): void {
    $employee = Employee::factory()->create();
    $type = shortLeaveTypeWithWorkflowStep();
    $request = ShortLeaveRequest::factory()->create([
        'employee_id' => $employee->id,
        'short_leave_type_id' => $type->id,
        'status' => WorkflowActionEnum::APPROVED->value,
    ]);

    (new ShortLeaveRequestUpdateAction)->handle(
        $request,
        new ShortLeaveRequestData(
            $employee->id,
            $type->id,
            CarbonImmutable::parse('2026-10-01'),
            '10:00:00',
            '12:00:00',
        ),
    );
})->throws(CannotUpdateRecord::class);

it('sets audit fields when authenticated user creates and updates a short leave request', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);

    $employee = Employee::factory()->create();
    $type = shortLeaveTypeWithWorkflowStep();

    $request = (new ShortLeaveRequestCreateAction)->handle(
        new ShortLeaveRequestData($employee->id, $type->id, CarbonImmutable::parse('2026-10-01'), '08:00:00', '10:00:00')
    );

    expect($request->created_by)->toBe($user->id)
        ->and($request->updated_by)->toBe($user->id);

    $updated = (new ShortLeaveRequestUpdateAction)->handle(
        $request,
        new ShortLeaveRequestData($employee->id, $type->id, CarbonImmutable::parse('2026-10-01'), '08:30:00', '10:30:00', 'approved')
    );

    expect($updated->updated_by)->toBe($user->id);
});

it('stores an optional Short Leave attachment after the request is created', function (): void {
    Storage::fake('public');
    $employee = Employee::factory()->create();
    $type = shortLeaveTypeWithWorkflowStep();

    $request = (new ShortLeaveRequestCreateAction)->handle(
        new ShortLeaveRequestData(
            $employee->id,
            $type->id,
            CarbonImmutable::parse('2026-10-01'),
            '09:00:00',
            '11:00:00',
        ),
        UploadedFile::fake()->create('short-leave.pdf', 10, 'application/pdf'),
    );

    expect($request->getMedia())->toHaveCount(1)
        ->and($request->getFirstMedia()?->file_name)->toBe('short-leave.pdf');
});
