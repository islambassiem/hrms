<?php

declare(strict_types=1);

namespace App\Data\HR;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class HRDashboardRecentQualificationData extends Data
{
    public function __construct(
        public int $id,
        public string $employeeName,
        public string $companyName,
        public string $qualification,
        public CarbonImmutable $updatedAt,
    ) {}
}
