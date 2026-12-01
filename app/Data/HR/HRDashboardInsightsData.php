<?php

declare(strict_types=1);

namespace App\Data\HR;

use Spatie\LaravelData\Data;

final class HRDashboardInsightsData extends Data
{
    /**
     * @param  list<HRDashboardUpcomingLeaveData>  $upcomingLeaves
     * @param  list<HRDashboardRecentQualificationData>  $recentQualifications
     * @param  list<HRDashboardRequestBreakdownData>  $requestsBreakdown
     * @param  list<HRDashboardCompanyComparisonData>  $companyComparison
     */
    public function __construct(
        public array $upcomingLeaves,
        public array $recentQualifications,
        public array $requestsBreakdown,
        public array $companyComparison,
        public bool $isGroupScope,
    ) {}
}
