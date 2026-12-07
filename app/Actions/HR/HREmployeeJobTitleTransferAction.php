<?php

declare(strict_types=1);

namespace App\Actions\HR;

use App\Concerns\HR\HREmployeeJobTitleTransferValidationRules;
use App\Data\HR\HREmployeeJobTitleTransferData;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeJobTitle;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

final class HREmployeeJobTitleTransferAction
{
    use HREmployeeJobTitleTransferValidationRules;

    /** @throws ValidationException */
    public function handle(Employee $employee, HREmployeeJobTitleTransferData $data): EmployeeJobTitle
    {
        Validator::make($data->toArray(), $this->updateRules())->validate();

        /** @var int|string|null $currentUserId */
        $currentUserId = Auth::id();

        throw_if(
            $currentUserId !== null && ! is_int($currentUserId),
            LogicException::class,
            'The authenticated user ID must be an integer.',
        );

        return DB::transaction(function () use ($employee, $data, $currentUserId): EmployeeJobTitle {
            $currentAssignment = EmployeeJobTitle::query()
                ->where('employee_id', $employee->id)
                ->whereNull('end_date')
                ->latest('start_date')
                ->lockForUpdate()
                ->first();

            if ($currentAssignment !== null) {
                if ($currentAssignment->job_title_id === $data->job_title_id) {
                    throw ValidationException::withMessages([
                        'job_title_id' => __('Select a different job title to create a new assignment.'),
                    ]);
                }

                if ($data->job_title_effective_date->lessThanOrEqualTo($currentAssignment->start_date)) {
                    throw ValidationException::withMessages([
                        'job_title_effective_date' => __('The effective date must be after the current job title start date.'),
                    ]);
                }

                $currentAssignment->update([
                    'end_date' => $data->job_title_effective_date->subDay()->toDateString(),
                    'updated_by' => $currentUserId ?? $currentAssignment->updated_by,
                ]);
            }

            /** @var EmployeeJobTitle $assignment */
            $assignment = EmployeeJobTitle::query()->create([
                'employee_id' => $employee->id,
                'job_title_id' => $data->job_title_id,
                'start_date' => $data->job_title_effective_date->toDateString(),
                'end_date' => null,
                'created_by' => $currentUserId,
                'updated_by' => $currentUserId,
            ]);

            return $assignment;
        });
    }
}
