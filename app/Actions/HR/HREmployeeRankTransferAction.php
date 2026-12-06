<?php

declare(strict_types=1);

namespace App\Actions\HR;

use App\Concerns\HR\HREmployeeRankTransferValidationRules;
use App\Data\HR\HREmployeeRankTransferData;
use App\Enums\EmployeeRankTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeRank;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

final class HREmployeeRankTransferAction
{
    use HREmployeeRankTransferValidationRules;

    /** @throws ValidationException */
    public function handle(Employee $employee, HREmployeeRankTransferData $data): EmployeeRank
    {
        Validator::make($data->toArray(), $this->updateRules())->validate();

        /** @var int|string|null $currentUserId */
        $currentUserId = Auth::id();

        throw_if(
            $currentUserId !== null && ! is_int($currentUserId),
            LogicException::class,
            'The authenticated user ID must be an integer.',
        );

        return DB::transaction(function () use ($employee, $data, $currentUserId): EmployeeRank {
            $currentRank = EmployeeRank::query()
                ->where('employee_id', $employee->id)
                ->where('type', $data->rank_type->value)
                ->whereNull('end_date')
                ->latest('start_date')
                ->lockForUpdate()
                ->first();

            $selectedRankId = $this->selectedRankId($data);

            if ($currentRank !== null) {
                if ($this->currentRankId($currentRank) === $selectedRankId) {
                    throw ValidationException::withMessages([
                        $this->rankField($data->rank_type) => __(
                            'Select a different rank to create a new assignment.',
                        ),
                    ]);
                }

                if (
                    $data->rank_effective_date->toDateString()
                    <= CarbonImmutable::parse($currentRank->start_date)->toDateString()
                ) {
                    throw ValidationException::withMessages([
                        'rank_effective_date' => __(
                            'The effective date must be after the current rank start date.',
                        ),
                    ]);
                }

                $currentRank->update([
                    'end_date' => $data->rank_effective_date->subDay()->toDateString(),
                    'updated_by' => $currentUserId ?? $currentRank->updated_by,
                ]);
            }

            /** @var EmployeeRank $rank */
            $rank = EmployeeRank::query()->create([
                'employee_id' => $employee->id,
                'type' => $data->rank_type->value,
                'academic_rank_id' => $data->rank_type === EmployeeRankTypeEnum::ACADEMIC
                    ? $selectedRankId
                    : null,
                'administrative_rank_id' => $data->rank_type === EmployeeRankTypeEnum::ADMINISTRATIVE
                    ? $selectedRankId
                    : null,
                'start_date' => $data->rank_effective_date->toDateString(),
                'end_date' => null,
                'created_by' => $currentUserId,
                'updated_by' => $currentUserId,
            ]);

            return $rank;
        });
    }

    private function selectedRankId(HREmployeeRankTransferData $data): int
    {
        $rankId = match ($data->rank_type) {
            EmployeeRankTypeEnum::ACADEMIC => $data->academic_rank_id,
            EmployeeRankTypeEnum::ADMINISTRATIVE => $data->administrative_rank_id,
        };

        throw_unless(
            is_int($rankId),
            LogicException::class,
            'The selected rank ID must match the selected rank type.',
        );

        return $rankId;
    }

    private function currentRankId(EmployeeRank $rank): ?int
    {
        $type = $rank->getAttribute('type');

        throw_unless(
            $type instanceof EmployeeRankTypeEnum,
            LogicException::class,
            'The persisted rank type must be a valid employee rank type.',
        );

        return match ($type) {
            EmployeeRankTypeEnum::ACADEMIC => $rank->academic_rank_id,
            EmployeeRankTypeEnum::ADMINISTRATIVE => $rank->administrative_rank_id,
        };
    }

    private function rankField(EmployeeRankTypeEnum $type): string
    {
        return match ($type) {
            EmployeeRankTypeEnum::ACADEMIC => 'academic_rank_id',
            EmployeeRankTypeEnum::ADMINISTRATIVE => 'administrative_rank_id',
        };
    }
}
