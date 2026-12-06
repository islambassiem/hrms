<?php

declare(strict_types=1);

namespace App\Concerns\Employee;

use App\Enums\IdentityTypeEnum;
use App\Models\Employee\EmployeeIdentity;
use Illuminate\Support\Fluent;
use Illuminate\Validation\Rule;

trait IdentityValidationRules
{
    /**
     * @return array<string, mixed>
     */
    public function createRules(): array
    {
        return [
            ...self::baseRules(),

            'identity_number' => [
                ...$this->identityNumber(),
                Rule::unique('employee_identities', 'identity_number'),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function updateRules(EmployeeIdentity $identity): array
    {
        return [
            ...self::baseRules(),

            'identity_number' => [
                ...$this->identityNumber(),
                Rule::unique('employee_identities', 'identity_number')
                    ->ignore($identity->id),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function baseRules(): array
    {
        return [
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id'),
            ],

            'identity_type_id' => [
                'required',
                'integer',
                Rule::exists('lookup_identity_types', 'id'),
            ],

            'place_of_issue' => [
                'nullable',
                'string',
                'max:255',
            ],

            'issue_date' => [
                'nullable',
                Rule::date()->nowOrPast(),
            ],

            'expiry_date' => [
                'required',
                Rule::date()->after('issue_date'),
                Rule::when(
                    fn (Fluent $input): bool => $this->isIqama($input),
                    [Rule::date()->afterToday()],
                ),
            ],
        ];
    }

    /**
     * @return array<mixed>
     */
    protected function identityNumber(): array
    {
        return [
            'required',
            'string',
            'max:15',
            Rule::when(
                fn (Fluent $input): bool => $this->isIqama($input),
                'digits:10',
            ),
        ];
    }

    /**
     * @param  Fluent<string, mixed>  $input
     */
    private function isIqama(Fluent $input): bool
    {
        $identityTypeId = $input->get('identity_type_id');

        return $identityTypeId === IdentityTypeEnum::IQAMA->value
            || $identityTypeId === (string) IdentityTypeEnum::IQAMA->value;
    }
}
