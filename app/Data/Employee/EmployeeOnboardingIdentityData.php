<?php

declare(strict_types=1);

namespace App\Data\Employee;

use App\Enums\IdentityTypeEnum;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

final class EmployeeOnboardingIdentityData extends Data
{
    public function __construct(
        public IdentityTypeEnum $type,
        public string $identity_number,
        #[WithCast(DateTimeInterfaceCast::class, ['Y-m-d', DATE_ATOM, 'Y-m-d\TH:i:s.u\Z'])]
        public CarbonImmutable $expiry_date,
        public ?string $place_of_issue = null,
        #[WithCast(DateTimeInterfaceCast::class, ['Y-m-d', DATE_ATOM, 'Y-m-d\TH:i:s.u\Z'])]
        public ?CarbonImmutable $issue_date = null,
    ) {}
}
