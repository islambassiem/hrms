<?php

declare(strict_types=1);

namespace App\Http\Requests\HR;

use App\Enums\DepartmentTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class IndexHREmployeesRequest extends FormRequest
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
            'search' => ['nullable', 'string', 'max:100'],
            'entity_ids' => ['sometimes', 'array'],
            'entity_ids.*' => [
                'integer',
                Rule::exists('lookup_departments', 'id')
                    ->where('type', DepartmentTypeEnum::ENTITY->value),
            ],
            'department_ids' => ['sometimes', 'array'],
            'department_ids.*' => ['integer', Rule::exists('lookup_departments', 'id')],
            'gender_ids' => ['sometimes', 'array'],
            'gender_ids.*' => ['integer', Rule::exists('lookup_genders', 'id')],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', Rule::exists('lookup_categories', 'id')],
            'nationality_ids' => ['sometimes', 'array'],
            'nationality_ids.*' => ['integer', Rule::exists('lookup_countries', 'id')],
            'scientific_degree_ids' => ['sometimes', 'array'],
            'scientific_degree_ids.*' => [
                'integer',
                Rule::exists('lookup_qualifications_scientific_degrees', 'id'),
            ],
            'sponsorship_ids' => ['sometimes', 'array'],
            'sponsorship_ids.*' => ['integer', Rule::exists('organizations', 'id')],
            'is_active' => ['nullable', 'boolean'],
            'employment_start_date' => ['nullable', 'date_format:Y-m-d'],
            'employment_end_date' => [
                'nullable',
                'date_format:Y-m-d',
                'after_or_equal:employment_start_date',
            ],
        ];
    }
}
