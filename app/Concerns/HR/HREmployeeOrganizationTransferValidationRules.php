<?php

declare(strict_types=1);

namespace App\Concerns\HR;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

trait HREmployeeOrganizationTransferValidationRules
{
    /**
     * @return array<string, array<mixed>|ValidationRule|string>
     */
    public function baseRules(): array
    {
        return [
            'organization_id' => ['required', 'integer', Rule::exists('organizations', 'id')],
            'start_date' => ['required', Rule::date()],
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
    public function updateRules(): array
    {
        return self::baseRules();
    }
}
