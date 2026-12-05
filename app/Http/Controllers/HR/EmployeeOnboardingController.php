<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\Employee\EmployeeOnboardingCreateAction;
use App\Data\Employee\EmployeeOnboardingData;
use App\Http\Requests\HR\StoreEmployeeOnboardingRequest;
use App\Http\Resources\HR\HREmployeeOnboardingFormDropdown;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

final class EmployeeOnboardingController
{
    public function create(HREmployeeOnboardingFormDropdown $dropdowns): Response
    {
        return Inertia::render('hr/employees/create', [
            'formOptions' => $dropdowns->dropdowns(),
        ]);
    }

    public function store(
        StoreEmployeeOnboardingRequest $request,
        EmployeeOnboardingCreateAction $action,
    ): RedirectResponse {
        $action->handle(EmployeeOnboardingData::fromPayload($request->validated()));

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Employee was created successfully.'),
        ]);

        return to_route('hr.employees.create');
    }
}
