<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\ShortLeave\ShortLeaveRequestDecisionNotificationAction;
use App\Actions\Workflow\WorkflowDecisionAction;
use App\Data\Workflow\WorkflowDecisionData;
use App\Enums\WorkflowActionEnum;
use App\Http\Requests\HR\DecideHRShortLeaveRequest;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

final class ShortLeaveDecisionController
{
    public function __invoke(
        DecideHRShortLeaveRequest $request,
        ShortLeaveRequest $shortLeave,
        WorkflowDecisionAction $workflowDecision,
        ShortLeaveRequestDecisionNotificationAction $notification,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        /** @var array{action: string, comment?: string|null} $validated */
        $validated = $request->validated();
        $data = new WorkflowDecisionData(
            WorkflowActionEnum::from($validated['action']),
            $validated['comment'] ?? null,
        );

        $workflowDecision->handle($shortLeave, $data, $user);
        $notification->handle($shortLeave->refresh(), $data->action);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data->action === WorkflowActionEnum::APPROVED
                ? __('Short Leave request approved successfully')
                : __('Short Leave request rejected successfully'),
        ]);

        return back();
    }
}
