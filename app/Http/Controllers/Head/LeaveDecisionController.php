<?php

declare(strict_types=1);

namespace App\Http\Controllers\Head;

use App\Actions\Leave\LeaveRequestDecisionNotificationAction;
use App\Actions\Workflow\WorkflowDecisionAction;
use App\Data\Workflow\WorkflowDecisionConstraint;
use App\Data\Workflow\WorkflowDecisionData;
use App\Enums\RoleEnum;
use App\Enums\WorkflowActionEnum;
use App\Http\Requests\Head\DecideHeadLeaveRequest;
use App\Models\Employee\Employee;
use App\Models\Leave\LeaveRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

final class LeaveDecisionController
{
    public function __invoke(
        DecideHeadLeaveRequest $request,
        LeaveRequest $leave,
        WorkflowDecisionAction $workflowDecision,
        LeaveRequestDecisionNotificationAction $notification,
    ): RedirectResponse {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        /** @var Employee $head */
        $head = $request->attributes->get('head');
        $departmentHeadRoleId = Role::query()
            ->where('name', RoleEnum::DEPARTMENT_HEAD->value)
            ->where('guard_name', 'web')
            ->value('id');

        abort_unless(is_int($departmentHeadRoleId), 403);

        /** @var array{action: string, comment?: string|null} $validated */
        $validated = $request->validated();
        $data = new WorkflowDecisionData(
            WorkflowActionEnum::from($validated['action']),
            $validated['comment'] ?? null,
        );

        $workflowDecision->handle(
            $leave,
            $data,
            $user,
            new WorkflowDecisionConstraint($head->id, $departmentHeadRoleId),
        );

        if ($data->action === WorkflowActionEnum::REJECTED) {
            $notification->handle($leave->refresh(), $data->action);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data->action === WorkflowActionEnum::APPROVED
                ? __('Leave request sent to HR for final approval successfully')
                : __('Leave request rejected successfully'),
        ]);

        return back();
    }
}
