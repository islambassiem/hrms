<?php

declare(strict_types=1);

namespace App\Data\HR;

use App\Concerns\HR\HREmployeeLeavePolicyTransferValidationRules;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class HREmployeeLeavePolicyTransferData extends Data
{
    use HREmployeeLeavePolicyTransferValidationRules;

    public function __construct(
        public int $leave_policy_id,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public CarbonImmutable $leave_policy_effective_date,
    ) {}
}
