<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\Employee\IdentityCreateAction;
use App\Actions\Employee\IdentityUpdateAction;
use App\Actions\HR\HREmployeeNotificationAction;
use App\Data\Employee\IdentityData;
use App\Enums\IdentityTypeEnum;
use App\Http\Requests\HR\HREmployeeIdentityRequest;
use App\Http\Resources\HR\HREmployeeIdentityResource;
use App\Http\Resources\Lookup\IdNameResource;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Lookup\IdentityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EmployeeIdentityController
{
    public function index(Request $request, Employee $employee): Response
    {
        return Inertia::render('hr/employees/identities/index', [
            'employee' => $this->employeeReference($employee),
            'identities' => HREmployeeIdentityResource::collection(
                $this->identities($employee)->get(),
            )->resolve($request),
        ]);
    }

    public function create(Request $request, Employee $employee): Response
    {
        return Inertia::render('hr/employees/identities/create', [
            'employee' => $this->employeeReference($employee),
            'identityTypes' => IdNameResource::collection(
                $this->identityTypes()->get(['id', 'name_en', 'name_ar']),
            )->resolve($request),
        ]);
    }

    public function store(
        HREmployeeIdentityRequest $request,
        Employee $employee,
        IdentityCreateAction $createIdentity,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $createIdentity->handle($this->identityData($request, $employee));
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Employee identity stored successfully'),
        ]);

        return to_route('hr.employees.identities.index', $employee);
    }

    public function edit(
        Request $request,
        Employee $employee,
        EmployeeIdentity $identity,
    ): Response {
        return Inertia::render('hr/employees/identities/edit', [
            'employee' => $this->employeeReference($employee),
            'identity' => HREmployeeIdentityResource::make(
                $this->identityFor($employee, $identity)->loadMissing(['type', 'media']),
            )->resolve($request),
        ]);
    }

    public function update(
        HREmployeeIdentityRequest $request,
        Employee $employee,
        EmployeeIdentity $identity,
        IdentityUpdateAction $updateIdentity,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $identity = $this->identityFor($employee, $identity);

        $updateIdentity->handle(
            $identity,
            $this->identityData($request, $employee, $identity),
        );
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Employee identity updated successfully'),
        ]);

        return to_route('hr.employees.identities.edit', [
            'employee' => $employee,
            'identity' => $identity,
        ]);
    }

    /** @return array{id: int, name: string} */
    private function employeeReference(Employee $employee): array
    {
        return ['id' => $employee->id, 'name' => $employee->name];
    }

    /** @return HasMany<EmployeeIdentity, Employee> */
    private function identities(Employee $employee): HasMany
    {
        return $employee->identifications()
            ->with(['type', 'media'])
            ->whereIn('identity_type_id', [
                IdentityTypeEnum::IQAMA->value,
                IdentityTypeEnum::PASSPORT->value,
            ])
            ->orderBy('identity_type_id');
    }

    /** @return Builder<IdentityType> */
    private function identityTypes(): Builder
    {
        return IdentityType::query()
            ->whereIn('id', [
                IdentityTypeEnum::IQAMA->value,
                IdentityTypeEnum::PASSPORT->value,
            ])
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    private function identityFor(
        Employee $employee,
        EmployeeIdentity $identity,
    ): EmployeeIdentity {
        abort_unless(
            $identity->employee_id === $employee->id
                && in_array($identity->identity_type_id, [
                    IdentityTypeEnum::IQAMA->value,
                    IdentityTypeEnum::PASSPORT->value,
                ], true),
            404,
        );

        return $identity;
    }

    private function identityData(
        HREmployeeIdentityRequest $request,
        Employee $employee,
        ?EmployeeIdentity $identity = null,
    ): IdentityData {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return IdentityData::from([
            ...$validated,
            'employee_id' => $employee->id,
            'identity_type_id' => $identity instanceof EmployeeIdentity
                ? $identity->identity_type_id
                : $validated['identity_type_id'],
        ]);
    }
}
