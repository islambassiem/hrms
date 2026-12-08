<?php

declare(strict_types=1);

namespace App\Actions\Leave;

use App\Enums\WorkflowActionEnum;
use App\Models\Leave\LeaveRequest;
use App\Models\User;
use App\Notifications\Leave\LeaveRequestDecisionNotification;

final class LeaveRequestDecisionNotificationAction
{
    public function handle(LeaveRequest $leaveRequest, WorkflowActionEnum $action): void
    {
        $user = $leaveRequest->employee()->first()?->user()->first();

        if (! $user instanceof User) {
            return;
        }

        $user->notify(new LeaveRequestDecisionNotification($leaveRequest, $action));
    }
}
