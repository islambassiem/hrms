<?php

declare(strict_types=1);

use App\Actions\Employee\EmployeeRankCreateAction;
use App\Data\Employee\EmployeeRankData;
use App\Enums\EmployeeRankTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeRank;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use Carbon\CarbonImmutable;

it('creates an academic employee rank assignment', function (): void {
    $employee = Employee::factory()->create();
    $academicRank = AcademicRank::factory()->create();

    $employeeRank = resolve(EmployeeRankCreateAction::class)->handle(new EmployeeRankData(
        employee_id: $employee->id,
        type: EmployeeRankTypeEnum::ACADEMIC,
        start_date: CarbonImmutable::parse('2026-01-01'),
        academic_rank_id: $academicRank->id,
    ));

    expect($employeeRank)
        ->toBeInstanceOf(EmployeeRank::class)
        ->type->toBe(EmployeeRankTypeEnum::ACADEMIC)
        ->academic_rank_id->toBe($academicRank->id)
        ->administrative_rank_id->toBeNull();

    $this->assertDatabaseHas('employee_ranks', [
        'id' => $employeeRank->id,
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC->value,
        'academic_rank_id' => $academicRank->id,
        'administrative_rank_id' => null,
    ]);
});

it('creates an administrative employee rank assignment', function (): void {
    $employee = Employee::factory()->create();
    $administrativeRank = AdministrativeRank::factory()->create();

    $employeeRank = resolve(EmployeeRankCreateAction::class)->handle(new EmployeeRankData(
        employee_id: $employee->id,
        type: EmployeeRankTypeEnum::ADMINISTRATIVE,
        start_date: CarbonImmutable::parse('2026-01-01'),
        administrative_rank_id: $administrativeRank->id,
    ));

    expect($employeeRank)
        ->type->toBe(EmployeeRankTypeEnum::ADMINISTRATIVE)
        ->academic_rank_id->toBeNull()
        ->administrative_rank_id->toBe($administrativeRank->id);
});

it('requires an academic rank for an academic employee rank assignment', function (): void {
    expectValidationError(
        fn () => resolve(EmployeeRankCreateAction::class)->handle(new EmployeeRankData(
            employee_id: Employee::factory()->create()->id,
            type: EmployeeRankTypeEnum::ACADEMIC,
            start_date: CarbonImmutable::parse('2026-01-01'),
        )),
        ['academic_rank_id'],
    );
});

it('prohibits an administrative rank on an academic employee rank assignment', function (): void {
    expectValidationError(
        fn () => resolve(EmployeeRankCreateAction::class)->handle(new EmployeeRankData(
            employee_id: Employee::factory()->create()->id,
            type: EmployeeRankTypeEnum::ACADEMIC,
            start_date: CarbonImmutable::parse('2026-01-01'),
            academic_rank_id: AcademicRank::factory()->create()->id,
            administrative_rank_id: AdministrativeRank::factory()->create()->id,
        )),
        ['administrative_rank_id'],
    );
});

it('validates the employee rank foreign keys and date order', function (): void {
    expectValidationError(
        fn () => resolve(EmployeeRankCreateAction::class)->handle(new EmployeeRankData(
            employee_id: 999,
            type: EmployeeRankTypeEnum::ADMINISTRATIVE,
            start_date: CarbonImmutable::parse('2026-02-01'),
            end_date: CarbonImmutable::parse('2026-01-01'),
            administrative_rank_id: 999,
        )),
        ['employee_id', 'administrative_rank_id', 'end_date'],
    );
});
