<?php

declare(strict_types=1);

namespace App\Data\Employee;

use App\Concerns\Employee\EmployeeRankValidationRules;
use App\Enums\EmployeeRankTypeEnum;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class EmployeeRankData extends Data
{
    use EmployeeRankValidationRules;

    public function __construct(
        public int $employee_id,
        public EmployeeRankTypeEnum $type,
        public CarbonImmutable $start_date,
        public ?CarbonImmutable $end_date = null,
        public ?int $academic_rank_id = null,
        public ?int $administrative_rank_id = null,
    ) {}
}
