<?php

declare(strict_types=1);

namespace App\Data\Employee;

use App\Concerns\Employee\EmployeeOrganizationalUnitValidationRules;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class EmployeeOrganizationalUnitEndData extends Data
{
    use EmployeeOrganizationalUnitValidationRules;

    public function __construct(
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public CarbonImmutable $end_date,
    ) {}
}
