<?php

declare(strict_types=1);

namespace App\Data\Workflow;

use App\Concerns\Workflow\WorkflowDecisionValidationRules;
use App\Enums\WorkflowActionEnum;
use Spatie\LaravelData\Data;

final class WorkflowDecisionData extends Data
{
    use WorkflowDecisionValidationRules;

    public function __construct(
        public WorkflowActionEnum $action,
        public ?string $comment = null,
    ) {}
}
