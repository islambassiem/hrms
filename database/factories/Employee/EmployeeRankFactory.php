<?php

declare(strict_types=1);

namespace Database\Factories\Employee;

use App\Enums\EmployeeRankTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeRank;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Date;

/**
 * @extends Factory<EmployeeRank>
 */
final class EmployeeRankFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(EmployeeRankTypeEnum::cases());
        $startDate = Date::parse(fake()->date());

        return [
            'employee_id' => Employee::factory(),
            'type' => $type,
            'academic_rank_id' => $type === EmployeeRankTypeEnum::ACADEMIC
                ? AcademicRank::factory()
                : null,
            'administrative_rank_id' => $type === EmployeeRankTypeEnum::ADMINISTRATIVE
                ? AdministrativeRank::factory()
                : null,
            'start_date' => $startDate,
            'end_date' => fake()->randomElement([null, $startDate->addYears(random_int(2, 5))]),
        ];
    }
}
