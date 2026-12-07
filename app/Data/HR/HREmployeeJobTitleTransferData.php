<?php

declare(strict_types=1);

namespace App\Data\HR;

use App\Concerns\HR\HREmployeeJobTitleTransferValidationRules;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class HREmployeeJobTitleTransferData extends Data
{
    use HREmployeeJobTitleTransferValidationRules;

    public function __construct(
        public int $job_title_id,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public CarbonImmutable $job_title_effective_date,
    ) {}
}
