<?php

declare(strict_types=1);

namespace App\Data\HR;

use Spatie\LaravelData\Data;

final class HRDashboardActionCenterData extends Data
{
    /**
     * @param  list<HRDashboardActionRequestData>  $requests
     */
    public function __construct(
        public array $requests,
    ) {}
}
