<?php

declare(strict_types=1);

namespace App\Actions\HR;

use App\Models\Employee\Employee;
use App\Models\User;
use App\Notifications\Employee\EmployeeRecordUpdatedNotification;

final class HREmployeeNotificationAction
{
    public function handle(Employee $employee): void
    {
        $user = $employee->user()->first();

        if (! $user instanceof User) {
            return;
        }

        $user->notify(new EmployeeRecordUpdatedNotification($employee));
    }
}
