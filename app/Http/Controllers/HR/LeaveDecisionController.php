<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\Leave\LeaveRequestDecisionNotificationAction;
use App\Actions\Workflow\WorkflowDecisionAction;
use App\Data\Workflow\WorkflowDecisionData;
use App\Enums\WorkflowActionEnum;
use App\Http\Requests\HR\DecideHRLeaveRequest;
use App\Models\Leave\LeaveRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class LeaveDecisionController
{
    public function __invoke(
        DecideHRLeaveRequest $request,
        LeaveRequest $leave,
        WorkflowDecisionAction $workflowDecision,
        LeaveRequestDecisionNotificationAction $notification,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        /** @var array{action: string, comment?: string|null} $validated */
        $validated = $request->validated();
        $data = new WorkflowDecisionData(
            WorkflowActionEnum::from($validated['action']),
            $validated['comment'] ?? null,
        );

        $workflowDecision->handle($leave, $data, $user);
        $notification->handle($leave->refresh(), $data->action);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data->action === WorkflowActionEnum::APPROVED
                ? __('Leave request approved successfully')
                : __('Leave request rejected successfully'),
        ]);

        return back();
    }
}
