<?php

declare(strict_types=1);

namespace App\Data\HR;

use App\Concerns\HR\HREmployeeProfileUpdateValidationRules;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class HREmployeeProfileUpdateData extends Data
{
    use HREmployeeProfileUpdateValidationRules;

    public function __construct(
        public ?int $head_id,
        public string $employee_code,
        public string $first_name_ar,
        public ?string $middle_name_ar,
        public ?string $third_name_ar,
        public string $last_name_ar,
        public string $first_name_en,
        public ?string $middle_name_en,
        public ?string $third_name_en,
        public string $last_name_en,
        public int $gender_id,
        public int $nationality_id,
        public int $category_id,
        public int $department_id,
        public ?int $marital_status_id,
        public ?int $religion_id,
        public ?int $special_need_id,
        public ?int $place_of_birth_id,
        public string $email,
        public string $official_email,
        public ?string $phone,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public CarbonImmutable $date_of_birth,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public CarbonImmutable $joining_date,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public ?CarbonImmutable $leaving_date,
        public ?string $home_telephone_number,
        public ?string $home_country_identity,
        public ?string $blood_type,
    ) {}
}
