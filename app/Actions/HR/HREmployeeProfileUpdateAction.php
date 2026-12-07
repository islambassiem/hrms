<?php

declare(strict_types=1);

namespace App\Actions\HR;

use App\Concerns\HR\HREmployeeProfileUpdateValidationRules;
use App\Data\HR\HREmployeeProfileUpdateData;
use App\Models\Employee\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use LogicException;

final class HREmployeeProfileUpdateAction
{
    use HREmployeeProfileUpdateValidationRules;

    public function handle(Employee $employee, HREmployeeProfileUpdateData $data): Employee
    {
        Validator::make(
            $data->toArray(),
            $this->updateRules($employee),
        )->validate();

        /** @var int|string|null $currentUserId */
        $currentUserId = Auth::id();

        throw_if(
            $currentUserId !== null && ! is_int($currentUserId),
            LogicException::class,
            'The authenticated user ID must be an integer.',
        );

        return DB::transaction(function () use ($employee, $data, $currentUserId): Employee {
            $user = $employee->user()->first();

            throw_unless(
                $user instanceof User,
                LogicException::class,
                'Every employee profile update requires an authenticated user account.',
            );

            /** @var array<string, mixed> $payload */
            $payload = [
                ...$data->toArray(),
                'updated_by' => $currentUserId ?? $employee->updated_by,
            ];

            unset($payload['official_email']);

            $employee->update($payload);

            if ($user->email !== $data->official_email) {
                $user->email = $data->official_email;
                $user->email_verified_at = null;
                $user->updated_by = $currentUserId ?? $user->updated_by;
                $user->save();
            }

            return $employee->refresh();
        });
    }
}
