<?php

declare(strict_types=1);

namespace App\Concerns\Employee;

use App\Enums\OrganizationalUnitTypeEnum;
use App\Models\Employee\EmployeeOrganizationalUnit;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait EmployeeOrganizationalUnitValidationRules
{
    /**
     * @return array<string, array<mixed>|ValidationRule|string>
     */
    public function baseRules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'organizational_unit_id' => [
                'required',
                'integer',
                Rule::exists('organizational_units', 'id')->whereIn(
                    'type',
                    array_map(
                        static fn (OrganizationalUnitTypeEnum $type): string => $type->value,
                        OrganizationalUnitTypeEnum::cases(),
                    ),
                ),
            ],
            'start_date' => ['required', Rule::date()],
            'end_date' => ['nullable', Rule::date()->afterOrEqual('start_date')],
        ];
    }

    /**
     * @return array<string, array<mixed>|ValidationRule|string>
     */
    public function createRules(): array
    {
        return self::baseRules();
    }

    /**
     * @return array<string, array<mixed>|ValidationRule|string>
     */
    public function updateRules(EmployeeOrganizationalUnit $assignment): array
    {
        return [
            'end_date' => [
                'required',
                Rule::date()->afterOrEqual(
                    CarbonImmutable::parse($assignment->start_date)->toDateString(),
                ),
            ],
        ];
    }
}
