<?php

declare(strict_types=1);

namespace App\Data\HR;

use Spatie\LaravelData\Data;

final class HRDashboardRequestBreakdownData extends Data
{
    public function __construct(
        public string $requestType,
        public int $pendingCount,
        public int $completedCount,
    ) {}
}
