<?php

declare(strict_types=1);

namespace App\Data\HR;

use App\Concerns\HR\HREmployeeRankTransferValidationRules;
use App\Enums\EmployeeRankTypeEnum;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class HREmployeeRankTransferData extends Data
{
    use HREmployeeRankTransferValidationRules;

    public function __construct(
        public EmployeeRankTypeEnum $rank_type,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public CarbonImmutable $rank_effective_date,
        public ?int $academic_rank_id = null,
        public ?int $administrative_rank_id = null,
    ) {}
}
