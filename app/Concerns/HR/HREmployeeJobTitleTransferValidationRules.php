<?php

declare(strict_types=1);

namespace App\Concerns\HR;

use Illuminate\Validation\Rule;

trait HREmployeeJobTitleTransferValidationRules
{
    /** @return array<string, array<mixed>|string> */
    public function updateRules(): array
    {
        return [
            'job_title_id' => ['required', 'integer', Rule::exists('lookup_job_titles', 'id')],
            'job_title_effective_date' => ['required', Rule::date()],
        ];
    }
}
