<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\OrganizationalUnitTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganizationalUnit;
use App\Models\Lookup\OrganizationalUnit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

final class EmployeeOrganizationalUnitSeeder extends Seeder
{
    /**
     * Seed supplementary organizational-unit memberships without creating
     * Employees, Users, or lookup records through nested factories.
     */
    public function run(): void
    {
        $employeeIds = Employee::query()->pluck('id');
        $organizationalUnitIds = OrganizationalUnit::query()
            ->whereIn(
                'type',
                array_map(
                    static fn (OrganizationalUnitTypeEnum $type): string => $type->value,
                    OrganizationalUnitTypeEnum::cases(),
                ),
            )
            ->pluck('id');

        if ($employeeIds->isEmpty() || $organizationalUnitIds->isEmpty()) {
            return;
        }

        foreach ($employeeIds as $employeeId) {
            EmployeeOrganizationalUnit::factory()->create([
                'employee_id' => $employeeId,
                'organizational_unit_id' => $organizationalUnitIds->random(),
                'start_date' => CarbonImmutable::today()->subMonths(6),
                'end_date' => null,
            ]);
        }
    }
}
