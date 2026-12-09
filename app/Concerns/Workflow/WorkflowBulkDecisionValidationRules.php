<?php

declare(strict_types=1);

namespace App\Concerns\Workflow;

use App\Enums\WorkflowActionEnum;
use App\Models\Workflow\WorkflowAction;
use Illuminate\Validation\Rule;

trait WorkflowBulkDecisionValidationRules
{
    /** @return array<string, array<mixed>|string> */
    public function baseRules(): array
    {
        return [
            'leave_ids' => ['required', 'array', 'min:1', 'max:100'],
            'leave_ids.*' => ['required', 'integer', 'distinct', Rule::exists('leave_requests', 'id')],
            'action' => [
                'required',
                Rule::in([
                    WorkflowActionEnum::APPROVED->value,
                    WorkflowActionEnum::REJECTED->value,
                ]),
            ],
            'comment' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /** @return array<string, array<mixed>|string> */
    public function createRules(): array
    {
        return $this->baseRules();
    }

    /** @return array<string, array<mixed>|string> */
    public function updateRules(WorkflowAction $workflowAction): array
    {
        return $this->baseRules();
    }
}
