<?php

declare(strict_types=1);

namespace App\Data\HR;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class HREmployeeDirectoryFiltersData extends Data
{
    /**
     * @param  list<int>|null  $entityIds
     * @param  list<int>|null  $departmentIds
     * @param  list<int>|null  $genderIds
     * @param  list<int>|null  $categoryIds
     * @param  list<int>|null  $nationalityIds
     * @param  list<int>|null  $scientificDegreeIds
     * @param  list<int>|null  $sponsorshipIds
     */
    public function __construct(
        public ?string $search = null,
        public ?array $entityIds = null,
        public ?array $departmentIds = null,
        public ?array $genderIds = null,
        public ?array $categoryIds = null,
        public ?array $nationalityIds = null,
        public ?array $scientificDegreeIds = null,
        public ?array $sponsorshipIds = null,
        public ?bool $isActive = null,
        public ?CarbonImmutable $employmentStartDate = null,
        public ?CarbonImmutable $employmentEndDate = null,
    ) {}
}
