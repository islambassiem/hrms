<?php

declare(strict_types=1);

namespace App\Actions\HR;

use App\Concerns\HR\HREmployeeOrganizationTransferValidationRules;
use App\Data\HR\HREmployeeOrganizationTransferData;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganization;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

final class HREmployeeOrganizationTransferAction
{
    use HREmployeeOrganizationTransferValidationRules;

    public function handle(
        Employee $employee,
        HREmployeeOrganizationTransferData $data,
    ): EmployeeOrganization {
        Validator::make(
            $data->toArray(),
            $this->updateRules(),
        )->validate();

        /** @var int|string|null $currentUserId */
        $currentUserId = Auth::id();

        throw_if(
            $currentUserId !== null && ! is_int($currentUserId),
            LogicException::class,
            'The authenticated user ID must be an integer.',
        );

        return DB::transaction(function () use ($employee, $data, $currentUserId): EmployeeOrganization {
            $currentSponsorship = EmployeeOrganization::query()
                ->where('employee_id', $employee->id)
                ->whereNull('end_date')
                ->lockForUpdate()
                ->first();

            if ($currentSponsorship !== null) {
                if ($currentSponsorship->organization_id === $data->organization_id) {
                    throw ValidationException::withMessages([
                        'organization_id' => __('Select a different organization to transfer the employee.'),
                    ]);
                }

                if ($data->start_date->lessThanOrEqualTo($currentSponsorship->start_date)) {
                    throw ValidationException::withMessages([
                        'start_date' => __('The transfer date must be after the current organization start date.'),
                    ]);
                }

                $currentSponsorship->update([
                    'end_date' => $data->start_date->subDay()->toDateString(),
                    'updated_by' => $currentUserId ?? $currentSponsorship->updated_by,
                ]);
            }

            /** @var EmployeeOrganization $sponsorship */
            $sponsorship = EmployeeOrganization::query()->create([
                'employee_id' => $employee->id,
                'organization_id' => $data->organization_id,
                'start_date' => $data->start_date->toDateString(),
                'end_date' => null,
                'created_by' => $currentUserId,
                'updated_by' => $currentUserId,
            ]);

            return $sponsorship;
        });
    }
}
