<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\ShortLeave\ShortLeaveRequestDecisionNotificationAction;
use App\Actions\Workflow\WorkflowBulkDecisionAction;
use App\Data\Workflow\WorkflowBulkDecisionData;
use App\Enums\WorkflowActionEnum;
use App\Http\Requests\HR\BulkDecideHRShortLeaveRequest;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class ShortLeaveBulkDecisionController
{
    public function __invoke(
        BulkDecideHRShortLeaveRequest $request,
        WorkflowBulkDecisionAction $workflowBulkDecision,
        ShortLeaveRequestDecisionNotificationAction $notification,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        /** @var array{short_leave_ids: list<int>, action: string, comment?: string|null} $validated */
        $validated = $request->validated();
        $data = new WorkflowBulkDecisionData(
            $validated['short_leave_ids'],
            WorkflowActionEnum::from($validated['action']),
            $validated['comment'] ?? null,
        );
        /** @var list<ShortLeaveRequest> $shortLeaves */
        $shortLeaves = ShortLeaveRequest::query()
            ->whereIn('id', $data->requestIds)
            ->get()
            ->all();
        $result = $workflowBulkDecision->handle($shortLeaves, $data, $user);

        foreach ($result->succeeded as $shortLeave) {
            if ($shortLeave instanceof ShortLeaveRequest) {
                $notification->handle($shortLeave, $data->action);
            }
        }

        $succeededCount = count($result->succeeded);
        $failureCount = count($result->failures);

        Inertia::flash('toast', [
            'type' => $failureCount === 0 ? 'success' : ($succeededCount > 0 ? 'warning' : 'error'),
            'message' => $failureCount === 0
                ? __('{{count}} Short Leave requests were decided successfully.', ['count' => $succeededCount])
                : __('{{success}} Short Leave requests were decided. {{failed}} could not be decided.', [
                    'success' => $succeededCount,
                    'failed' => $failureCount,
                ]),
        ]);

        return back();
    }
}
