<?php

declare(strict_types=1);

namespace Database\Factories\Employee;

use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganizationalUnit;
use App\Models\Lookup\OrganizationalUnit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeOrganizationalUnit>
 */
final class EmployeeOrganizationalUnitFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startDate = CarbonImmutable::parse(fake()->date());

        return [
            'employee_id' => Employee::factory(),
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'start_date' => $startDate,
            'end_date' => fake()->randomElement([null, $startDate->addYear()]),
        ];
    }
}
