<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Data\HR\HRLeaveRequestFiltersData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\WorkflowActionEnum;
use App\Http\Requests\HR\IndexHRLeaveRequestsRequest;
use App\Http\Resources\HR\HRLeaveEmployeeOptionResource;
use App\Http\Resources\HR\HRLeaveRequestResource;
use App\Http\Resources\Leave\LeaveTypeOptionResource;
use App\Http\Resources\Lookup\IdNameResource;
use App\Lookups\GenderLookup;
use App\Models\Leave\LeaveRequest;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\User;
use App\Queries\HR\HRLeaveRequestQuery;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class LeaveController
{
    public function index(
        IndexHRLeaveRequestsRequest $request,
        HRLeaveRequestQuery $query,
        GenderLookup $genders,
    ): Response {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();
        $filters = HRLeaveRequestFiltersData::from([
            'employeeId' => $validated['employee_id'] ?? null,
            'departmentId' => $validated['department_id'] ?? null,
            'genderId' => $validated['gender_id'] ?? null,
            'leaveTypeId' => $validated['leave_type_id'] ?? null,
            'status' => $validated['status'] ?? null,
            'startDate' => $validated['start_date'] ?? null,
            'endDate' => $validated['end_date'] ?? null,
        ]);

        return Inertia::render('hr/leaves/index', [
            'filters' => [
                'employeeId' => $filters->employeeId,
                'departmentId' => $filters->departmentId,
                'genderId' => $filters->genderId,
                'leaveTypeId' => $filters->leaveTypeId,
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
                        ->where(function ($departments): void {
                            $departments
                                ->whereNull('type')
                                ->orWhere('type', OrganizationalUnitTypeEnum::DEPARTMENT->value);
                        })
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                )->resolve($request),
                'genders' => IdNameResource::collection($genders->get())->resolve($request),
                'leaveTypes' => LeaveTypeOptionResource::collection(
                    $query->leaveTypes()->get(),
                )->resolve($request),
                'statuses' => array_map(
                    static fn (WorkflowActionEnum $status): string => $status->value,
                    WorkflowActionEnum::cases(),
                ),
            ],
            'leaveRequests' => HRLeaveRequestResource::collection(
                $query->run($filters)
                    ->paginate(20)
                    ->withQueryString(),
            ),
        ]);
    }

    public function show(Request $request, LeaveRequest $leave): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);
        $leave->load([
            'employee.department',
            'employee.gender',
            'leaveType',
            'media',
            'workflowActions.actor',
            'workflowActions.workflowStep',
        ]);

        return Inertia::render('hr/leaves/show', [
            'leaveRequest' => HRLeaveRequestResource::make($leave)->resolve($request),
        ]);
    }
}
