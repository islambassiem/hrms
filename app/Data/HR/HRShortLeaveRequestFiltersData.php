<?php

declare(strict_types=1);

namespace App\Data\HR;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class HRShortLeaveRequestFiltersData extends Data
{
    public function __construct(
        public ?int $employeeId = null,
        public ?int $departmentId = null,
        public ?int $genderId = null,
        public ?int $shortLeaveTypeId = null,
        public ?string $status = null,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public ?CarbonImmutable $startDate = null,
        #[WithCast(DateTimeInterfaceCast::class, 'Y-m-d')]
        public ?CarbonImmutable $endDate = null,
    ) {}
}
