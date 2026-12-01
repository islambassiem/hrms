<?php

declare(strict_types=1);

namespace App\Data\HR;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class HRDashboardActionRequestData extends Data
{
    public function __construct(
        public int $id,
        public string $requestType,
        public string $employeeName,
        public string $companyName,
        public CarbonImmutable $submittedAt,
        public string $statusLabel,
        public bool $isOlderThan48Hours,
    ) {}
}
