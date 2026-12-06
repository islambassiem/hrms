<?php

declare(strict_types=1);

namespace App\Concerns\HR;

use App\Enums\EmployeeRankTypeEnum;
use Illuminate\Validation\Rule;

trait HREmployeeRankTransferValidationRules
{
    /** @return array<string, array<mixed>|string> */
    public function updateRules(): array
    {
        return [
            'rank_type' => ['required', Rule::enum(EmployeeRankTypeEnum::class)],
            'academic_rank_id' => [
                'nullable',
                'integer',
                'required_if:rank_type,'.EmployeeRankTypeEnum::ACADEMIC->value,
                'prohibited_unless:rank_type,'.EmployeeRankTypeEnum::ACADEMIC->value,
                Rule::exists('lookup_academic_ranks', 'id'),
            ],
            'administrative_rank_id' => [
                'nullable',
                'integer',
                'required_if:rank_type,'.EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                'prohibited_unless:rank_type,'.EmployeeRankTypeEnum::ADMINISTRATIVE->value,
                Rule::exists('lookup_administrative_ranks', 'id'),
            ],
            'rank_effective_date' => ['required', Rule::date()],
        ];
    }
}
