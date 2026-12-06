<?php

declare(strict_types=1);

use App\Enums\EmployeeRankTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeRank;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use Carbon\CarbonImmutable;

it('casts rank type and resolves the rank lookup relationships', function (): void {
    $academicRank = AcademicRank::factory()->create();
    $administrativeRank = AdministrativeRank::factory()->create();

    $academicEmployeeRank = EmployeeRank::factory()->create([
        'type' => EmployeeRankTypeEnum::ACADEMIC,
        'academic_rank_id' => $academicRank->id,
        'administrative_rank_id' => null,
    ]);
    $administrativeEmployeeRank = EmployeeRank::factory()->create([
        'type' => EmployeeRankTypeEnum::ADMINISTRATIVE,
        'academic_rank_id' => null,
        'administrative_rank_id' => $administrativeRank->id,
    ]);

    expect($academicEmployeeRank)
        ->type->toBe(EmployeeRankTypeEnum::ACADEMIC)
        ->academicRank->is($academicRank)->toBeTrue()
        ->administrativeRank->toBeNull();
    expect($administrativeEmployeeRank)
        ->type->toBe(EmployeeRankTypeEnum::ADMINISTRATIVE)
        ->academicRank->toBeNull()
        ->administrativeRank->is($administrativeRank)->toBeTrue();
});

it('resolves the latest current employee rank for each rank type', function (): void {
    $employee = Employee::factory()->create();
    $earlierAcademicRank = EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC,
        'start_date' => CarbonImmutable::parse('2024-01-01'),
        'end_date' => null,
    ]);
    $latestAcademicRank = EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC,
        'start_date' => CarbonImmutable::parse('2025-01-01'),
        'end_date' => null,
    ]);
    $administrativeRank = EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ADMINISTRATIVE,
        'start_date' => CarbonImmutable::parse('2025-06-01'),
        'end_date' => null,
    ]);

    $employee->load('latestCurrentAcademicRank', 'latestCurrentAdministrativeRank');

    expect($employee->latestCurrentAcademicRank)
        ->not->toBeNull()
        ->id->toBe($latestAcademicRank->id)
        ->not->toBe($earlierAcademicRank->id);
    expect($employee->latestCurrentAdministrativeRank)
        ->not->toBeNull()
        ->id->toBe($administrativeRank->id);
});
