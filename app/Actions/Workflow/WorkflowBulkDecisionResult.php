<?php

declare(strict_types=1);

namespace App\Actions\Workflow;

use App\Models\Leave\LeaveRequest;
use App\Models\ShortLeave\ShortLeaveRequest;

final class WorkflowBulkDecisionResult
{
    /**
     * @param  list<LeaveRequest|ShortLeaveRequest>  $succeeded
     * @param  array<int, string>  $failures
     */
    public function __construct(
        public readonly array $succeeded,
        public readonly array $failures,
    ) {}
}
