<?php

declare(strict_types=1);

namespace App\Data\Workflow;

use App\Concerns\Workflow\WorkflowBulkDecisionValidationRules;
use App\Enums\WorkflowActionEnum;
use Spatie\LaravelData\Data;

final class WorkflowBulkDecisionData extends Data
{
    use WorkflowBulkDecisionValidationRules;

    /** @param list<int> $requestIds */
    public function __construct(
        public array $requestIds,
        public WorkflowActionEnum $action,
        public ?string $comment = null,
    ) {}
}
