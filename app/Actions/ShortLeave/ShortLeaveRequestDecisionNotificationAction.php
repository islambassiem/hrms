<?php

declare(strict_types=1);

namespace App\Actions\ShortLeave;

use App\Enums\WorkflowActionEnum;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use App\Notifications\ShortLeave\ShortLeaveRequestDecisionNotification;

final class ShortLeaveRequestDecisionNotificationAction
{
    public function handle(ShortLeaveRequest $shortLeaveRequest, WorkflowActionEnum $action): void
    {
        $user = $shortLeaveRequest->employee()->first()?->user()->first();

        if (! $user instanceof User) {
            return;
        }

        $user->notify(new ShortLeaveRequestDecisionNotification($shortLeaveRequest, $action));
    }
}
