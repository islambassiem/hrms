<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\Employee\AddressCreateAction;
use App\Actions\Employee\AddressUpdateAction;
use App\Actions\HR\HREmployeeNotificationAction;
use App\Data\Employee\AddressData;
use App\Http\Requests\HR\HREmployeeAddressRequest;
use App\Http\Resources\HR\HREmployeeAddressResource;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EmployeeAddressController
{
    public function edit(Request $request, Employee $employee): Response
    {
        return Inertia::render('hr/employees/address/edit', [
            'employee' => $this->employeeReference($employee),
            'address' => $this->addressResource($employee, $request),
        ]);
    }

    public function store(
        HREmployeeAddressRequest $request,
        Employee $employee,
        AddressCreateAction $createAddress,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        abort_if($employee->address()->exists(), 409);

        $createAddress->handle($this->addressData($request, $employee));
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Employee address stored successfully'),
        ]);

        return to_route('hr.employees.address.edit', $employee);
    }

    public function update(
        HREmployeeAddressRequest $request,
        Employee $employee,
        AddressUpdateAction $updateAddress,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $address = $employee->address()->first();

        abort_unless($address instanceof EmployeeAddress, 404);

        $updateAddress->handle($address, $this->addressData($request, $employee));
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Employee address updated successfully'),
        ]);

        return to_route('hr.employees.address.edit', $employee);
    }

    /** @return array{id: int, name: string} */
    private function employeeReference(Employee $employee): array
    {
        return ['id' => $employee->id, 'name' => $employee->name];
    }

    /**
     * @return array{
     *     id: int,
     *     shortAddress: string,
     *     buildingNumber: string|null,
     *     street: string|null,
     *     secondaryNumber: string|null,
     *     district: string|null,
     *     postalCode: string|null,
     *     city: string|null
     * }|null
     */
    private function addressResource(Employee $employee, Request $request): ?array
    {
        $address = $employee->address()->first();

        return $address instanceof EmployeeAddress
            ? HREmployeeAddressResource::make($address)->toArray($request)
            : null;
    }

    private function addressData(
        HREmployeeAddressRequest $request,
        Employee $employee,
    ): AddressData {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        return AddressData::from([
            ...$validated,
            'employee_id' => $employee->id,
        ]);
    }
}
