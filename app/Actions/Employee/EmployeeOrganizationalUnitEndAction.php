<?php

declare(strict_types=1);

namespace App\Actions\Employee;

use App\Concerns\Employee\EmployeeOrganizationalUnitValidationRules;
use App\Data\Employee\EmployeeOrganizationalUnitEndData;
use App\Models\Employee\EmployeeOrganizationalUnit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

final class EmployeeOrganizationalUnitEndAction
{
    use EmployeeOrganizationalUnitValidationRules;

    /**
     * @throws ValidationException
     */
    public function handle(
        EmployeeOrganizationalUnit $assignment,
        EmployeeOrganizationalUnitEndData $data,
    ): EmployeeOrganizationalUnit {
        Validator::make($data->toArray(), $this->updateRules($assignment))->validate();

        /** @var int|string|null $currentUserId */
        $currentUserId = Auth::id();

        throw_if(
            $currentUserId !== null && ! is_int($currentUserId),
            LogicException::class,
            'The authenticated user ID must be an integer.',
        );

        return DB::transaction(function () use ($assignment, $data, $currentUserId): EmployeeOrganizationalUnit {
            /** @var EmployeeOrganizationalUnit $lockedAssignment */
            $lockedAssignment = EmployeeOrganizationalUnit::query()
                ->whereKey($assignment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedAssignment->end_date !== null) {
                throw ValidationException::withMessages([
                    'end_date' => __('This organizational unit assignment has already ended.'),
                ]);
            }

            $lockedAssignment->update([
                'end_date' => $data->end_date->toDateString(),
                'updated_by' => $currentUserId ?? $lockedAssignment->updated_by,
            ]);

            return $lockedAssignment->refresh();
        });
    }
}
