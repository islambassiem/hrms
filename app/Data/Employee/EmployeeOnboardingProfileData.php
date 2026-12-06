<?php

declare(strict_types=1);

namespace App\Data\Employee;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class EmployeeOnboardingProfileData extends Data
{
    public function __construct(
        public string $employee_code,
        public string $first_name_ar,
        public string $last_name_ar,
        public string $first_name_en,
        public string $last_name_en,
        public int $gender_id,
        public int $nationality_id,
        public int $category_id,
        public int $department_id,
        public string $email,
        #[WithCast(DateTimeInterfaceCast::class, ['Y-m-d', DATE_ATOM, 'Y-m-d\TH:i:s.u\Z'])]
        public CarbonImmutable $date_of_birth,
        #[WithCast(DateTimeInterfaceCast::class, ['Y-m-d', DATE_ATOM, 'Y-m-d\TH:i:s.u\Z'])]
        public CarbonImmutable $joining_date,
        public ?int $head_id = null,
        public ?string $middle_name_ar = null,
        public ?string $third_name_ar = null,
        public ?string $middle_name_en = null,
        public ?string $third_name_en = null,
        public ?int $marital_status_id = null,
        public ?int $religion_id = null,
        public ?int $special_need_id = null,
        public ?int $place_of_birth_id = null,
        public ?string $phone = null,
        public ?string $home_telephone_number = null,
        public ?string $home_country_identity = null,
        public ?string $blood_type = null,
    ) {}
}
