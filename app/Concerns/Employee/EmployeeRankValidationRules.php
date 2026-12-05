<?php

declare(strict_types=1);

namespace App\Concerns\Employee;

use App\Enums\EmployeeRankTypeEnum;
use App\Models\Employee\EmployeeRank;
use Illuminate\Validation\Rule;

trait EmployeeRankValidationRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function createRules(): array
    {
        return self::baseRules();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function updateRules(EmployeeRank $employeeRank): array
    {
        return self::baseRules();
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function baseRules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'type' => ['required', Rule::enum(EmployeeRankTypeEnum::class)],
            'academic_rank_id' => [
                'nullable',
                'integer',
                'required_if:type,'.EmployeeRankTypeEnum::ACADEMIC->value,
                'prohibited_unless:type,'.EmployeeRankTypeEnum::ACADEMIC->value,
                Rule::exists('lookup_academic_ranks', 'id'),
            ],
            'administrative_rank_id' => [
                'nullable',
                'integer',
                'required_if:type,'.EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                'prohibited_unless:type,'.EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                Rule::exists('lookup_administrative_ranks', 'id'),
            ],
            'start_date' => ['required', Rule::date()],
            'end_date' => ['nullable', Rule::date()->after('start_date')],
        ];
    }
}
