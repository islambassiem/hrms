<?php

declare(strict_types=1);

namespace App\Data\Employee;

use App\Enums\EmployeeRankTypeEnum;
use Spatie\LaravelData\Data;

final class EmployeeOnboardingRankData extends Data
{
    public function __construct(
        public EmployeeRankTypeEnum $type,
        public ?int $academic_rank_id = null,
        public ?int $administrative_rank_id = null,
    ) {}
}
