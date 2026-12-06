<?php

declare(strict_types=1);

namespace App\Actions\Employee;

use App\Concerns\Employee\EmployeeRankValidationRules;
use App\Data\Employee\EmployeeRankData;
use App\Models\Employee\EmployeeRank;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

final class EmployeeRankCreateAction
{
    use EmployeeRankValidationRules;

    public function handle(EmployeeRankData $data): EmployeeRank
    {
        Validator::make(
            $data->toArray(),
            $this->createRules(),
        )->validate();

        /** @var int|null $currentUserId */
        $currentUserId = Auth::id();

        return DB::transaction(function () use ($data, $currentUserId): EmployeeRank {
            /** @var array<string, mixed> $payload */
            $payload = [
                ...$data->toArray(),
                'created_by' => $currentUserId,
                'updated_by' => $currentUserId,
            ];

            /** @var EmployeeRank $employeeRank */
            $employeeRank = EmployeeRank::query()->create($payload);

            return $employeeRank;
        });
    }
}
