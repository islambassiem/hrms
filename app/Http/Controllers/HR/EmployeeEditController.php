<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\HR\HREmployeeOrganizationTransferAction;
use App\Actions\HR\HREmployeeProfileUpdateAction;
use App\Data\HR\HREmployeeOrganizationTransferData;
use App\Data\HR\HREmployeeProfileUpdateData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Http\Requests\HR\UpdateHREmployeeRequest;
use App\Http\Resources\HR\HREmployeeEditResource;
use App\Http\Resources\Lookup\IdNameResource;
use App\Lookups\GenderLookup;
use App\Models\Employee\Employee;
use App\Models\Lookup\Category;
use App\Models\Lookup\Country;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Organization\Organization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

final class EmployeeEditController
{
    public function edit(
        Request $request,
        Employee $employee,
        GenderLookup $genders,
    ): Response {
        $employee->loadMissing('sponsorship');

        return Inertia::render('hr/employees/edit', [
            'employee' => HREmployeeEditResource::make($employee)->resolve($request),
            'formOptions' => [
                'departments' => $this->options(
                    OrganizationalUnit::query()
                        ->where('type', OrganizationalUnitTypeEnum::DEPARTMENT->value)
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                    $request,
                ),
                'genders' => $this->options($genders->get(), $request),
                'categories' => $this->options(
                    Category::query()
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                    $request,
                ),
                'nationalities' => $this->options(
                    Country::query()
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                    $request,
                ),
                'organizations' => $this->options(
                    Organization::query()
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                    $request,
                ),
                'managers' => $this->options(
                    Employee::query()
                        ->whereKeyNot($employee->id)
                        ->where('is_active', true)
                        ->orderBy('first_name_en')
                        ->orderBy('last_name_en')
                        ->get([
                            'id',
                            'first_name_en',
                            'middle_name_en',
                            'third_name_en',
                            'last_name_en',
                            'first_name_ar',
                            'middle_name_ar',
                            'third_name_ar',
                            'last_name_ar',
                        ]),
                    $request,
                ),
            ],
        ]);
    }

    public function update(
        UpdateHREmployeeRequest $request,
        Employee $employee,
        HREmployeeProfileUpdateAction $profileUpdate,
        HREmployeeOrganizationTransferAction $organizationTransfer,
    ): RedirectResponse {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        DB::transaction(function () use (
            $employee,
            $validated,
            $profileUpdate,
            $organizationTransfer,
        ): void {
            $profilePayload = [
                ...$validated,
                'marital_status_id' => $employee->marital_status_id,
                'religion_id' => $employee->religion_id,
                'special_need_id' => $employee->special_need_id,
                'place_of_birth_id' => $employee->place_of_birth_id,
            ];

            $profileUpdate->handle(
                $employee,
                HREmployeeProfileUpdateData::from($profilePayload),
            );

            $organizationId = $validated['organization_id'] ?? null;
            $organizationStartDate = $validated['organization_start_date'] ?? null;

            if (! is_int($organizationId) || ! is_string($organizationStartDate)) {
                return;
            }

            $currentSponsorship = $employee->sponsorship()->first();

            if ($currentSponsorship?->organization_id === $organizationId) {
                return;
            }

            $organizationTransfer->handle(
                $employee,
                HREmployeeOrganizationTransferData::from([
                    'organization_id' => $organizationId,
                    'start_date' => $organizationStartDate,
                ]),
            );
        });

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Employee updated successfully'),
        ]);

        return to_route('hr.employees.edit', $employee);
    }

    /**
     * @param  iterable<int, mixed>  $models
     * @return list<array{id: int, name: string}>
     */
    private function options(iterable $models, Request $request): array
    {
        /** @var list<array{id: int, name: string}> $options */
        $options = IdNameResource::collection($models)->resolve($request);

        return $options;
    }
}
