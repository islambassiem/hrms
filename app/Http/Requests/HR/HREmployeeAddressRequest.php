<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Concerns\Employee\AddressValidationRules;
use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeAddress;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class HREmployeeAddressRequest extends FormRequest
{
    use AddressValidationRules;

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
        abort_unless($employee instanceof Employee, 404);

        $address = $employee->address()->first();

        $shortAddress = Rule::unique('employee_addresses', 'short_address');

        if ($address instanceof EmployeeAddress) {
            $shortAddress = $shortAddress->ignore($address->id);
        }

        return [
            ...$this->baseRules(),
            'employee_id' => ['prohibited'],
            'short_address' => ['required', 'string', 'max:255', $shortAddress],
        ];
    }
}
