<?php

declare(strict_types=1);

namespace App\Data\HR;

use Spatie\LaravelData\Data;

final class HRDashboardCompanyComparisonData extends Data
{
    public function __construct(
        public int $companyId,
        public string $companyName,
        public int $activeEmployees,
        public int $pendingRequests,
        public int $employeesAwayToday,
    ) {}
}
