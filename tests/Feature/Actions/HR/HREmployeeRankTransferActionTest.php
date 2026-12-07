<?php

declare(strict_types=1);

use App\Actions\HR\HREmployeeRankTransferAction;
use App\Data\HR\HREmployeeRankTransferData;
use App\Enums\EmployeeRankTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeRank;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use App\Models\User;
use Illuminate\Validation\ValidationException;

test('HR rank transfer closes the current academic rank and creates a successor', function (): void {
    $actor = User::factory()->create();
    $employee = Employee::factory()->create();
    $previousRank = AcademicRank::factory()->create();
    $nextRank = AcademicRank::factory()->create();
    $currentRank = EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC,
        'academic_rank_id' => $previousRank->id,
        'administrative_rank_id' => null,
        'start_date' => '2024-01-01',
        'end_date' => null,
    ]);

    $this->actingAs($actor);

    $successor = resolve(HREmployeeRankTransferAction::class)->handle(
        $employee,
        HREmployeeRankTransferData::from([
            'rank_type' => EmployeeRankTypeEnum::ACADEMIC->value,
            'academic_rank_id' => $nextRank->id,
            'rank_effective_date' => '2025-01-01',
        ]),
    );

    expect($currentRank->refresh()->end_date?->toDateString())->toBe('2024-12-31')
        ->and($successor->employee_id)->toBe($employee->id)
        ->and($successor->type)->toBe(EmployeeRankTypeEnum::ACADEMIC)
        ->and($successor->academic_rank_id)->toBe($nextRank->id)
        ->and($successor->administrative_rank_id)->toBeNull()
        ->and($successor->start_date?->toDateString())->toBe('2025-01-01')
        ->and($successor->end_date)->toBeNull()
        ->and($successor->created_by)->toBe($actor->id)
        ->and($successor->updated_by)->toBe($actor->id);
});

test('HR rank transfer creates a first administrative rank without changing the academic rank', function (): void {
    $employee = Employee::factory()->create();
    $academicRank = AcademicRank::factory()->create();
    $administrativeRank = AdministrativeRank::factory()->create();
    $currentAcademicRank = EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC,
        'academic_rank_id' => $academicRank->id,
        'administrative_rank_id' => null,
        'start_date' => '2024-01-01',
        'end_date' => null,
    ]);

    $successor = resolve(HREmployeeRankTransferAction::class)->handle(
        $employee,
        HREmployeeRankTransferData::from([
            'rank_type' => EmployeeRankTypeEnum::ADMINISTRATIVE->value,
            'administrative_rank_id' => $administrativeRank->id,
            'rank_effective_date' => '2025-01-01',
        ]),
    );

    expect($currentAcademicRank->refresh()->end_date)->toBeNull()
        ->and($successor->type)->toBe(EmployeeRankTypeEnum::ADMINISTRATIVE)
        ->and($successor->academic_rank_id)->toBeNull()
        ->and($successor->administrative_rank_id)->toBe($administrativeRank->id);
});

test('HR rank transfer rejects an unchanged rank and an invalid effective date', function (): void {
    $employee = Employee::factory()->create();
    $currentRank = AcademicRank::factory()->create();
    $nextRank = AcademicRank::factory()->create();
    EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC,
        'academic_rank_id' => $currentRank->id,
        'administrative_rank_id' => null,
        'start_date' => '2024-01-01',
        'end_date' => null,
    ]);

    expect(fn (): EmployeeRank => resolve(HREmployeeRankTransferAction::class)->handle(
        $employee,
        HREmployeeRankTransferData::from([
            'rank_type' => EmployeeRankTypeEnum::ACADEMIC->value,
            'academic_rank_id' => $currentRank->id,
            'rank_effective_date' => '2025-01-01',
        ]),
    ))->toThrow(ValidationException::class);

    expect(fn (): EmployeeRank => resolve(HREmployeeRankTransferAction::class)->handle(
        $employee,
        HREmployeeRankTransferData::from([
            'rank_type' => EmployeeRankTypeEnum::ACADEMIC->value,
            'academic_rank_id' => $nextRank->id,
            'rank_effective_date' => '2024-01-01',
        ]),
    ))->toThrow(ValidationException::class);
});
