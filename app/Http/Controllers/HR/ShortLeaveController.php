<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Data\HR\HRShortLeaveRequestFiltersData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\WorkflowActionEnum;
use App\Http\Requests\HR\IndexHRShortLeaveRequestsRequest;
use App\Http\Resources\Head\DepartmentHeadShortLeaveTypeOptionResource;
use App\Http\Resources\HR\HRLeaveEmployeeOptionResource;
use App\Http\Resources\HR\HRShortLeaveRequestResource;
use App\Http\Resources\Lookup\IdNameResource;
use App\Lookups\GenderLookup;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\ShortLeave\ShortLeaveRequest;
use App\Models\User;
use App\Queries\HR\HRShortLeaveRequestQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ShortLeaveController
{
    public function index(
        IndexHRShortLeaveRequestsRequest $request,
        HRShortLeaveRequestQuery $query,
        GenderLookup $genders,
    ): Response {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $filters = HRShortLeaveRequestFiltersData::from([
            'employeeId' => $validated['employee_id'] ?? null,
            'departmentId' => $validated['department_id'] ?? null,
            'genderId' => $validated['gender_id'] ?? null,
            'shortLeaveTypeId' => $validated['short_leave_type_id'] ?? null,
            'status' => $validated['status'] ?? null,
            'startDate' => $validated['start_date'] ?? null,
            'endDate' => $validated['end_date'] ?? null,
        ]);

        return Inertia::render('hr/short-leaves/index', [
            'filters' => [
                'employeeId' => $filters->employeeId,
                'departmentId' => $filters->departmentId,
                'genderId' => $filters->genderId,
                'shortLeaveTypeId' => $filters->shortLeaveTypeId,
                'status' => $filters->status,
                'startDate' => $filters->startDate?->toDateString(),
                'endDate' => $filters->endDate?->toDateString(),
            ],
            'filterOptions' => [
                'employees' => HRLeaveEmployeeOptionResource::collection(
                    $query->employees()->get(),
                )->resolve($request),
                'departments' => IdNameResource::collection(
                    OrganizationalUnit::query()
                        ->where('type', OrganizationalUnitTypeEnum::DEPARTMENT->value)
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                )->resolve($request),
                'genders' => IdNameResource::collection($genders->get())->resolve($request),
                'shortLeaveTypes' => DepartmentHeadShortLeaveTypeOptionResource::collection(
                    $query->shortLeaveTypes()->get(),
                )->resolve($request),
                'statuses' => array_map(
                    static fn (WorkflowActionEnum $status): string => $status->value,
                    WorkflowActionEnum::cases(),
                ),
            ],
            'shortLeaveRequests' => HRShortLeaveRequestResource::collection(
                $query->run($filters)
                    ->paginate(20)
                    ->withQueryString(),
            ),
        ]);
    }

    public function show(Request $request, ShortLeaveRequest $shortLeave): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);
        $shortLeave->load([
            'employee.department',
            'employee.gender',
            'shortLeaveType',
            'media',
            'workflowActions.actor',
            'workflowActions.workflowStep',
        ]);

        return Inertia::render('hr/short-leaves/show', [
            'shortLeaveRequest' => HRShortLeaveRequestResource::make($shortLeave)->resolve($request),
        ]);
    }
}
