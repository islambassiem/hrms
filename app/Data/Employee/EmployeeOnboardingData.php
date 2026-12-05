<?php

declare(strict_types=1);

namespace App\Data\Employee;

use App\Concerns\Employee\EmployeeOnboardingValidationRules;
use InvalidArgumentException;
use Spatie\LaravelData\Data;

final class EmployeeOnboardingData extends Data
{
    use EmployeeOnboardingValidationRules;

    /**
     * @param  list<EmployeeOnboardingQualificationData>  $qualifications
     */
    public function __construct(
        public EmployeeOnboardingProfileData $employee,
        public EmployeeOnboardingIdentityData $identity,
        public int $job_title_id,
        public int $organization_id,
        public int $leave_policy_id,
        public ?EmployeeOnboardingAddressData $address = null,
        public ?EmployeeOnboardingIdentityData $passport = null,
        public ?EmployeeOnboardingRankData $rank = null,
        public array $qualifications = [],
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromPayload(array $payload): self
    {
        $qualifications = [];

        foreach (self::optionalList($payload, 'qualifications') as $qualification) {
            $qualifications[] = EmployeeOnboardingQualificationData::from($qualification);
        }

        return new self(
            employee: EmployeeOnboardingProfileData::from(self::requiredPayload($payload, 'employee')),
            identity: EmployeeOnboardingIdentityData::from(self::requiredPayload($payload, 'identity')),
            job_title_id: self::requiredInteger($payload, 'job_title_id'),
            organization_id: self::requiredInteger($payload, 'organization_id'),
            leave_policy_id: self::requiredInteger($payload, 'leave_policy_id'),
            address: self::optionalPayload($payload, 'address') === null ? null : EmployeeOnboardingAddressData::from(self::optionalPayload($payload, 'address')),
            passport: self::optionalPayload($payload, 'passport') === null ? null : EmployeeOnboardingIdentityData::from(self::optionalPayload($payload, 'passport')),
            rank: self::optionalPayload($payload, 'rank') === null ? null : EmployeeOnboardingRankData::from(self::optionalPayload($payload, 'rank')),
            qualifications: $qualifications,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private static function requiredPayload(array $payload, string $key): array
    {
        $value = $payload[$key] ?? null;

        return self::associativePayload($value, $key);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private static function optionalPayload(array $payload, string $key): ?array
    {
        if (! array_key_exists($key, $payload) || $payload[$key] === null) {
            return null;
        }

        return self::requiredPayload($payload, $key);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array<string, mixed>>
     */
    private static function optionalList(array $payload, string $key): array
    {
        if (! array_key_exists($key, $payload) || $payload[$key] === null) {
            return [];
        }

        $items = $payload[$key];

        if (! is_array($items)) {
            throw new InvalidArgumentException("The {$key} payload must be a list.");
        }

        $list = [];

        foreach ($items as $item) {
            $list[] = self::associativePayload($item, "Every {$key} item");
        }

        return $list;
    }

    /**
     * @return array<string, mixed>
     */
    private static function associativePayload(mixed $value, string $context): array
    {
        if (! is_array($value)) {
            throw new InvalidArgumentException("The {$context} payload must be an array.");
        }

        $payload = [];

        foreach ($value as $key => $item) {
            if (! is_string($key)) {
                throw new InvalidArgumentException("The {$context} payload keys must be strings.");
            }

            $payload[$key] = $item;
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function requiredInteger(array $payload, string $key): int
    {
        $value = $payload[$key] ?? null;

        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new InvalidArgumentException("The {$key} payload must be an integer.");
    }
}
