<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Enums\DepartmentTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexHRDashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can(PermissionEnum::HR_PAGE->value);
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return [
            'entity_id' => [
                'nullable',
                'integer',
                Rule::exists('lookup_departments', 'id')
                    ->where('type', DepartmentTypeEnum::ENTITY->value),
            ],
        ];
    }
}
