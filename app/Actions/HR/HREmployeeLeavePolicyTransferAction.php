<?php

declare(strict_types=1);

namespace App\Actions\HR;

use App\Concerns\HR\HREmployeeLeavePolicyTransferValidationRules;
use App\Data\HR\HREmployeeLeavePolicyTransferData;
use App\Models\Employee\Employee;
use App\Models\Leave\EmployeeLeavePolicy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

final class HREmployeeLeavePolicyTransferAction
{
    use HREmployeeLeavePolicyTransferValidationRules;

    /** @throws ValidationException */
    public function handle(Employee $employee, HREmployeeLeavePolicyTransferData $data): EmployeeLeavePolicy
    {
        Validator::make($data->toArray(), $this->updateRules())->validate();

        /** @var int|string|null $currentUserId */
        $currentUserId = Auth::id();

        throw_if(
            $currentUserId !== null && ! is_int($currentUserId),
            LogicException::class,
            'The authenticated user ID must be an integer.',
        );

        return DB::transaction(function () use ($employee, $data, $currentUserId): EmployeeLeavePolicy {
            $currentAssignment = EmployeeLeavePolicy::query()
                ->where('employee_id', $employee->id)
                ->whereNull('end_date')
                ->latest('start_date')
                ->lockForUpdate()
                ->first();

            if ($currentAssignment !== null) {
                if ($currentAssignment->leave_policy_id === $data->leave_policy_id) {
                    throw ValidationException::withMessages([
                        'leave_policy_id' => __('Select a different leave policy to create a new assignment.'),
                    ]);
                }

                if ($data->leave_policy_effective_date->lessThanOrEqualTo($currentAssignment->start_date)) {
                    throw ValidationException::withMessages([
                        'leave_policy_effective_date' => __('The effective date must be after the current leave policy start date.'),
                    ]);
                }

                $currentAssignment->update([
                    'end_date' => $data->leave_policy_effective_date->subDay()->toDateString(),
                    'updated_by' => $currentUserId ?? $currentAssignment->updated_by,
                ]);
            }

            /** @var EmployeeLeavePolicy $assignment */
            $assignment = EmployeeLeavePolicy::query()->create([
                'employee_id' => $employee->id,
                'leave_policy_id' => $data->leave_policy_id,
                'start_date' => $data->leave_policy_effective_date->toDateString(),
                'end_date' => null,
                'created_by' => $currentUserId,
                'updated_by' => $currentUserId,
            ]);

            return $assignment;
        });
    }
}
