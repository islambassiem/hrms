<?php

declare(strict_types=1);

namespace App\Data\Employee;

use Spatie\LaravelData\Data;

final class EmployeeOnboardingAddressData extends Data
{
    public function __construct(
        public string $short_address,
        public ?string $building_number = null,
        public ?string $street = null,
        public ?string $secondary_number = null,
        public ?string $district = null,
        public ?string $postal_code = null,
        public ?string $city = null,
    ) {}
}
