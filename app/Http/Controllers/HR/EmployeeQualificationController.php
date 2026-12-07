<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\HR\HREmployeeNotificationAction;
use App\Actions\Qualification\QualificationCreateAction;
use App\Actions\Qualification\QualificationUpdateAction;
use App\Data\Qualification\QualificationData;
use App\Http\Requests\HR\StoreHREmployeeQualificationRequest;
use App\Http\Requests\HR\UpdateHREmployeeQualificationRequest;
use App\Http\Resources\Employee\QualificationResource;
use App\Http\Resources\Lookup\QualificationFormDropdown;
use App\Models\Employee\Employee;
use App\Models\Qualifications\Qualification;
use App\Queries\Qualification\EmployeeQualificationsQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class EmployeeQualificationController
{
    public function index(Employee $employee): Response
    {
        return Inertia::render('hr/employees/qualifications/index', [
            'employee' => $this->employeeReference($employee),
            'qualifications' => QualificationResource::collection(
                resolve(EmployeeQualificationsQuery::class)->run($employee)->get(),
            ),
        ]);
    }

    public function create(Employee $employee): Response
    {
        return Inertia::render('hr/employees/qualifications/create', [
            'employee' => $this->employeeReference($employee),
            'props' => resolve(QualificationFormDropdown::class)->dropdowns(),
        ]);
    }

    public function store(
        StoreHREmployeeQualificationRequest $request,
        Employee $employee,
        QualificationCreateAction $createQualification,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $createQualification->handle(
            QualificationData::from($request),
            $request->file('attachments'),
        );
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('The qualification stored successfully'),
        ]);

        return to_route('hr.employees.qualifications.index', $employee);
    }

    public function show(
        Request $request,
        Employee $employee,
        Qualification $qualification,
    ): Response {
        return Inertia::render('hr/employees/qualifications/show', [
            'employee' => $this->employeeReference($employee),
            'qualification' => $this->qualificationResource($employee, $qualification, $request),
        ]);
    }

    public function edit(
        Request $request,
        Employee $employee,
        Qualification $qualification,
    ): Response {
        return Inertia::render('hr/employees/qualifications/edit', [
            'employee' => $this->employeeReference($employee),
            'qualification' => $this->qualificationResource($employee, $qualification, $request),
            'props' => resolve(QualificationFormDropdown::class)->dropdowns(),
        ]);
    }

    public function update(
        UpdateHREmployeeQualificationRequest $request,
        Employee $employee,
        Qualification $qualification,
        QualificationUpdateAction $updateQualification,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $qualification = $this->qualificationFor($employee, $qualification);

        $updateQualification->handle($qualification, QualificationData::from($request));
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Qualification updated successfully'),
        ]);

        return back();
    }

    /** @return array{id: int, name: string} */
    private function employeeReference(Employee $employee): array
    {
        return [
            'id' => $employee->id,
            'name' => $employee->name,
        ];
    }

    /** @return array<string, mixed> */
    private function qualificationResource(
        Employee $employee,
        Qualification $qualification,
        Request $request,
    ): array {
        return QualificationResource::make(
            $this->qualificationFor($employee, $qualification)
                ->loadMissing(EmployeeQualificationsQuery::resourceRelations()),
        )->toArray($request);
    }

    private function qualificationFor(
        Employee $employee,
        Qualification $qualification,
    ): Qualification {
        abort_unless($qualification->employee_id === $employee->id, 404);

        return $qualification;
    }
}
