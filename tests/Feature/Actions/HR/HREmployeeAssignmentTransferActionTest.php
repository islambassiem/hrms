<?php

declare(strict_types=1);

use App\Actions\HR\HREmployeeJobTitleTransferAction;
use App\Actions\HR\HREmployeeLeavePolicyTransferAction;
use App\Data\HR\HREmployeeJobTitleTransferData;
use App\Data\HR\HREmployeeLeavePolicyTransferData;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeJobTitle;
use App\Models\Leave\EmployeeLeavePolicy;
use App\Models\Leave\LeavePolicy;
use App\Models\Lookup\JobTitle;
use App\Models\User;
use Illuminate\Validation\ValidationException;

test('HR job title transfer closes the current assignment and creates a successor', function (): void {
    $actor = User::factory()->create();
    $employee = Employee::factory()->create();
    $previousTitle = JobTitle::factory()->create();
    $nextTitle = JobTitle::factory()->create();
    $currentAssignment = EmployeeJobTitle::factory()->create([
        'employee_id' => $employee->id,
        'job_title_id' => $previousTitle->id,
        'start_date' => '2024-01-01',
        'end_date' => null,
    ]);

    $this->actingAs($actor);

    $successor = resolve(HREmployeeJobTitleTransferAction::class)->handle(
        $employee,
        HREmployeeJobTitleTransferData::from([
            'job_title_id' => $nextTitle->id,
            'job_title_effective_date' => '2025-01-01',
        ]),
    );

    expect($currentAssignment->refresh()->end_date?->toDateString())->toBe('2024-12-31')
        ->and($successor->employee_id)->toBe($employee->id)
        ->and($successor->job_title_id)->toBe($nextTitle->id)
        ->and($successor->start_date?->toDateString())->toBe('2025-01-01')
        ->and($successor->end_date)->toBeNull();
});

test('HR job title transfer rejects an unchanged assignment', function (): void {
    $employee = Employee::factory()->create();
    $title = JobTitle::factory()->create();
    EmployeeJobTitle::factory()->create([
        'employee_id' => $employee->id,
        'job_title_id' => $title->id,
        'start_date' => '2024-01-01',
        'end_date' => null,
    ]);

    expect(fn (): EmployeeJobTitle => resolve(HREmployeeJobTitleTransferAction::class)->handle(
        $employee,
        HREmployeeJobTitleTransferData::from([
            'job_title_id' => $title->id,
            'job_title_effective_date' => '2025-01-01',
        ]),
    ))->toThrow(ValidationException::class);
});

test('HR leave policy transfer closes the current assignment and creates a successor', function (): void {
    $actor = User::factory()->create();
    $employee = Employee::factory()->create();
    $previousPolicy = LeavePolicy::factory()->create();
    $nextPolicy = LeavePolicy::factory()->create();
    $currentAssignment = EmployeeLeavePolicy::factory()->create([
        'employee_id' => $employee->id,
        'leave_policy_id' => $previousPolicy->id,
        'start_date' => '2024-01-01',
        'end_date' => null,
    ]);

    $this->actingAs($actor);

    $successor = resolve(HREmployeeLeavePolicyTransferAction::class)->handle(
        $employee,
        HREmployeeLeavePolicyTransferData::from([
            'leave_policy_id' => $nextPolicy->id,
            'leave_policy_effective_date' => '2025-01-01',
        ]),
    );

    expect($currentAssignment->refresh()->end_date?->toDateString())->toBe('2024-12-31')
        ->and($successor->employee_id)->toBe($employee->id)
        ->and($successor->leave_policy_id)->toBe($nextPolicy->id)
        ->and($successor->start_date?->toDateString())->toBe('2025-01-01')
        ->and($successor->end_date)->toBeNull();
});

test('HR leave policy transfer rejects an effective date before the current assignment', function (): void {
    $employee = Employee::factory()->create();
    $previousPolicy = LeavePolicy::factory()->create();
    $nextPolicy = LeavePolicy::factory()->create();
    EmployeeLeavePolicy::factory()->create([
        'employee_id' => $employee->id,
        'leave_policy_id' => $previousPolicy->id,
        'start_date' => '2024-01-01',
        'end_date' => null,
    ]);

    expect(fn (): EmployeeLeavePolicy => resolve(HREmployeeLeavePolicyTransferAction::class)->handle(
        $employee,
        HREmployeeLeavePolicyTransferData::from([
            'leave_policy_id' => $nextPolicy->id,
            'leave_policy_effective_date' => '2023-12-31',
        ]),
    ))->toThrow(ValidationException::class);
});
