<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\Leave\LeaveRequestDecisionNotificationAction;
use App\Actions\Workflow\WorkflowBulkDecisionAction;
use App\Data\Workflow\WorkflowBulkDecisionData;
use App\Enums\WorkflowActionEnum;
use App\Http\Requests\HR\BulkDecideHRLeaveRequest;
use App\Models\Leave\LeaveRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class LeaveBulkDecisionController
{
    public function __invoke(
        BulkDecideHRLeaveRequest $request,
        WorkflowBulkDecisionAction $workflowBulkDecision,
        LeaveRequestDecisionNotificationAction $notification,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        /** @var array{leave_ids: list<int>, action: string, comment?: string|null} $validated */
        $validated = $request->validated();
        $data = new WorkflowBulkDecisionData(
            $validated['leave_ids'],
            WorkflowActionEnum::from($validated['action']),
            $validated['comment'] ?? null,
        );
        /** @var list<LeaveRequest> $leaves */
        $leaves = LeaveRequest::query()
            ->whereIn('id', $data->requestIds)
            ->get()
            ->all();
        $result = $workflowBulkDecision->handle($leaves, $data, $user);

        foreach ($result->succeeded as $leave) {
            if ($leave instanceof LeaveRequest) {
                $notification->handle($leave, $data->action);
            }
        }

        $succeededCount = count($result->succeeded);
        $failureCount = count($result->failures);

        Inertia::flash('toast', [
            'type' => $failureCount === 0 ? 'success' : ($succeededCount > 0 ? 'warning' : 'error'),
            'message' => $failureCount === 0
                ? __('{{count}} Leave requests were decided successfully.', ['count' => $succeededCount])
                : __('{{success}} Leave requests were decided. {{failed}} could not be decided.', [
                    'success' => $succeededCount,
                    'failed' => $failureCount,
                ]),
        ]);

        return back();
    }
}
