<?php

declare(strict_types=1);

namespace App\Concerns\HR;

use Illuminate\Validation\Rule;

trait HREmployeeLeavePolicyTransferValidationRules
{
    /** @return array<string, array<mixed>|string> */
    public function updateRules(): array
    {
        return [
            'leave_policy_id' => ['required', 'integer', Rule::exists('leave_policies', 'id')],
            'leave_policy_effective_date' => ['required', Rule::date()],
        ];
    }
}
