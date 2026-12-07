<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Enums\IdentityTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeIdentity;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class HREmployeeIdentityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(PermissionEnum::HR_PAGE->value);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $employee = $this->route('employee');
        $identity = $this->route('identity');

        abort_unless($employee instanceof Employee, 404);
        abort_if($identity !== null && ! $identity instanceof EmployeeIdentity, 404);

        $identityTypeId = $identity instanceof EmployeeIdentity
            ? $identity->identity_type_id
            : $this->integerInput('identity_type_id');
        $isIqama = $identityTypeId === IdentityTypeEnum::IQAMA->value;

        $identityNumber = Rule::unique('employee_identities', 'identity_number');

        if ($identity instanceof EmployeeIdentity) {
            $identityNumber = $identityNumber->ignore($identity->id);
        }

        $rules = [
            'employee_id' => ['prohibited'],
            'identity_number' => [
                'required',
                'string',
                'max:15',
                $isIqama ? 'digits:10' : 'max:15',
                $identityNumber,
            ],
            'place_of_issue' => ['nullable', 'string', 'max:255'],
            'issue_date' => ['nullable', Rule::date()->nowOrPast()],
            'expiry_date' => [
                'required',
                Rule::date()->after('issue_date'),
                ...($isIqama ? [Rule::date()->afterToday()] : []),
            ],
        ];

        if ($identity instanceof EmployeeIdentity) {
            return [
                ...$rules,
                'identity_type_id' => ['prohibited'],
            ];
        }

        return [
            ...$rules,
            'identity_type_id' => [
                'required',
                'integer',
                Rule::in([
                    IdentityTypeEnum::IQAMA->value,
                    IdentityTypeEnum::PASSPORT->value,
                ]),
                Rule::unique('employee_identities', 'identity_type_id')
                    ->where('employee_id', $employee->id),
            ],
        ];
    }

    private function integerInput(string $key): ?int
    {
        $value = $this->input($key);

        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && ctype_digit($value) ? (int) $value : null;
    }
}
