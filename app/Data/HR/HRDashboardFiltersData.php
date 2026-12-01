<?php

declare(strict_types=1);

namespace App\Data\HR;

use Spatie\LaravelData\Data;

final class HRDashboardFiltersData extends Data
{
    public function __construct(
        public ?int $entityId = null,
    ) {}
}
