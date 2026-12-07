<?php

declare(strict_types=1);

namespace App\Data\Employee;

use App\Concerns\Employee\EmployeeOrganizationalUnitValidationRules;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class EmployeeOrganizationalUnitData extends Data
{
    use EmployeeOrganizationalUnitValidationRules;

    public function __construct(
        public int $employee_id,
        public int $organizational_unit_id,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public CarbonImmutable $start_date,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public ?CarbonImmutable $end_date = null,
    ) {}
}
