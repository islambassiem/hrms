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

    /**
     * @return array<string, array<mixed>|string>
     */
    protected function requestIdsRules(string $field, string $table): array
    {
        return [
            $field => ['required', 'array', 'min:1', 'max:100'],
            $field.'.*' => ['required', 'integer', 'distinct', Rule::exists($table, 'id')],
        ];
    }
}
