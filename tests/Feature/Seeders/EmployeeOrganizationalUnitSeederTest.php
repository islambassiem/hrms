<?php

declare(strict_types=1);

use App\Enums\OrganizationalUnitTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganizationalUnit;
use App\Models\Lookup\Gender;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\User;
use Database\Seeders\EmployeeOrganizationalUnitSeeder;

test('the employee organizational unit seeder reuses existing employees and organizational units', function (): void {
    $employees = Employee::factory(3)->create();
    OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT,
    ]);
    OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::COLLEGE,
    ]);
    OrganizationalUnit::factory()->create(['type' => null]);

    $validOrganizationalUnitIds = OrganizationalUnit::query()
        ->whereIn('type', array_map(
            static fn (OrganizationalUnitTypeEnum $type): string => $type->value,
            OrganizationalUnitTypeEnum::cases(),
        ))
        ->pluck('id');

    $employeeCount = Employee::query()->count();
    $organizationalUnitCount = OrganizationalUnit::query()->count();
    $genderCount = Gender::query()->count();
    $userCount = User::query()->count();

    $this->seed(EmployeeOrganizationalUnitSeeder::class);

    expect(Employee::query()->count())->toBe($employeeCount)
        ->and(OrganizationalUnit::query()->count())->toBe($organizationalUnitCount)
        ->and(Gender::query()->count())->toBe($genderCount)
        ->and(User::query()->count())->toBe($userCount)
        ->and(EmployeeOrganizationalUnit::query()->count())->toBe($employees->count())
        ->and(EmployeeOrganizationalUnit::query()
            ->whereNotIn('organizational_unit_id', $validOrganizationalUnitIds)
            ->count())->toBe(0);
});
