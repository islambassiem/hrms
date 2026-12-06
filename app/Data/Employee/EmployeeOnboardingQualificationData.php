<?php

declare(strict_types=1);

namespace App\Data\Employee;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class EmployeeOnboardingQualificationData extends Data
{
    public function __construct(
        public int $major_id,
        public ?int $minor_id = null,
        public ?int $educational_sublevel_id = null,
        public ?int $included_specialty_id = null,
        public ?string $institution_name = null,
        public ?string $college_name = null,
        public ?int $scientific_degree_id = null,
        #[WithCast(DateTimeInterfaceCast::class, ['Y-m-d', DATE_ATOM, 'Y-m-d\TH:i:s.u\Z'])]
        public ?CarbonImmutable $graduation_date = null,
        public ?int $graduation_country_id = null,
        public bool $is_last_qualification = false,
        public ?int $rating_id = null,
        public ?string $gpa = null,
        public ?int $gpa_type_id = null,
        public ?int $study_type_id = null,
        public ?string $city = null,
    ) {}
}
