<?php

declare(strict_types=1);

namespace App\Data\HR;

use App\Models\Lookup\Department;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;

final class HRDashboardData extends Data
{
    /**
     * @param  Collection<int, Department>  $entities
     */
    public function __construct(
        public Collection $entities,
        public HRDashboardMetricsData $metrics,
        public HRDashboardActionCenterData $actionCenter,
        public HRDashboardInsightsData $insights,
        public ?int $selectedEntityId = null,
    ) {}
}
