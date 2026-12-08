<?php

declare(strict_types=1);

namespace App\Actions\Employee;

use App\Concerns\Employee\EmployeeOrganizationalUnitValidationRules;
use App\Data\Employee\EmployeeOrganizationalUnitData;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganizationalUnit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

final class EmployeeOrganizationalUnitCreateAction
{
    use EmployeeOrganizationalUnitValidationRules;

    /**
     * @throws ValidationException
     */
    public function handle(EmployeeOrganizationalUnitData $data): EmployeeOrganizationalUnit
    {
        Validator::make($data->toArray(), $this->createRules())->validate();

        /** @var int|string|null $currentUserId */
        $currentUserId = Auth::id();

        throw_if(
            $currentUserId !== null && ! is_int($currentUserId),
            LogicException::class,
            'The authenticated user ID must be an integer.',
        );

        return DB::transaction(function () use ($data, $currentUserId): EmployeeOrganizationalUnit {
            // Serializing writes through the Employee row prevents two concurrent
            // requests from opening the same Employee/Organizational Unit pair.
            Employee::query()
                ->whereKey($data->employee_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $data->end_date instanceof CarbonImmutable) {
                $duplicateCurrentAssignment = EmployeeOrganizationalUnit::query()
                    ->where('employee_id', $data->employee_id)
                    ->where('organizational_unit_id', $data->organizational_unit_id)
                    ->whereNull('end_date')
                    ->lockForUpdate()
                    ->exists();

                if ($duplicateCurrentAssignment) {
                    throw ValidationException::withMessages([
                        'organizational_unit_id' => __(
                            'The employee already has a current assignment to this organizational unit.',
                        ),
                    ]);
                }
            }

            /** @var array<string, mixed> $payload */
            $payload = [
                ...$data->toArray(),
                'created_by' => $currentUserId,
                'updated_by' => $currentUserId,
            ];

            /** @var EmployeeOrganizationalUnit $assignment */
            $assignment = EmployeeOrganizationalUnit::query()->create($payload);

            return $assignment;
        });
    }
}
