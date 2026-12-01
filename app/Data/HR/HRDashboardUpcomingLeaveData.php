<?php

declare(strict_types=1);

namespace App\Data\HR;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class HRDashboardUpcomingLeaveData extends Data
{
    public function __construct(
        public int $id,
        public string $employeeName,
        public string $companyName,
        public string $leaveType,
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
    ) {}
}
