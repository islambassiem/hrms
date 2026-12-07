<?php

declare(strict_types=1);

namespace App\Data\HR;

use App\Concerns\HR\HREmployeeOrganizationTransferValidationRules;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class HREmployeeOrganizationTransferData extends Data
{
    use HREmployeeOrganizationTransferValidationRules;

    public function __construct(
        public int $organization_id,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public CarbonImmutable $start_date,
    ) {}
}
