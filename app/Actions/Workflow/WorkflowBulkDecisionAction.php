<?php

declare(strict_types=1);

namespace App\Actions\Workflow;

use App\Concerns\Workflow\WorkflowBulkDecisionValidationRules;
use App\Data\Workflow\WorkflowBulkDecisionData;
use App\Data\Workflow\WorkflowDecisionData;
use App\Models\Leave\LeaveRequest;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Runs request workflow decisions independently so one ineligible request does not hide valid results.
 */
final class WorkflowBulkDecisionAction
{
    use WorkflowBulkDecisionValidationRules;

    /**
     * @param  list<LeaveRequest|ShortLeaveRequest>  $requests
     */
    public function handle(
        array $requests,
        WorkflowBulkDecisionData $data,
        User $user,
    ): WorkflowBulkDecisionResult {
        Validator::make($data->toArray(), $this->createRules())->validate();

        $succeeded = [];
        $failures = [];
        $decisionData = new WorkflowDecisionData($data->action, $data->comment);
        $workflowDecision = resolve(WorkflowDecisionAction::class);

        foreach ($requests as $request) {
            try {
                $workflowDecision->handle($request, $decisionData, $user);
                $succeeded[] = $request->refresh();
            } catch (ValidationException $exception) {
                $failures[$request->id] = $this->firstValidationMessage($exception);
            }
        }

        return new WorkflowBulkDecisionResult($succeeded, $failures);
    }

    private function firstValidationMessage(ValidationException $exception): string
    {
        $errors = $exception->errors();

        foreach ($errors as $messages) {
            if (! is_array($messages)) {
                continue;
            }

            foreach ($messages as $message) {
                if (is_string($message)) {
                    return $message;
                }
            }
        }

        return $this->fallbackValidationMessage();
    }

    private function fallbackValidationMessage(): string
    {
        $fallback = __('The request could not be decided.');

        return is_string($fallback) ? $fallback : 'The request could not be decided.';
    }
}
