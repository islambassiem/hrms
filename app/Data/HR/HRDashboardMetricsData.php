<?php

declare(strict_types=1);

namespace App\Data\HR;

use Spatie\LaravelData\Data;

final class HRDashboardMetricsData extends Data
{
    public function __construct(
        public int $pendingRequests,
        public int $employeesAwayToday,
        public int $newRequests,
        public int $totalActiveEmployees,
        public int $maleActiveEmployees,
        public int $femaleActiveEmployees,
    ) {}
}
