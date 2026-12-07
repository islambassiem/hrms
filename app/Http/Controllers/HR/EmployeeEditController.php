<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\HR\HREmployeeJobTitleTransferAction;
use App\Actions\HR\HREmployeeLeavePolicyTransferAction;
use App\Actions\HR\HREmployeeNotificationAction;
use App\Actions\HR\HREmployeeOrganizationTransferAction;
use App\Actions\HR\HREmployeeProfileUpdateAction;
use App\Actions\HR\HREmployeeRankTransferAction;
use App\Data\HR\HREmployeeJobTitleTransferData;
use App\Data\HR\HREmployeeLeavePolicyTransferData;
use App\Data\HR\HREmployeeOrganizationTransferData;
use App\Data\HR\HREmployeeProfileUpdateData;
use App\Data\HR\HREmployeeRankTransferData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Http\Requests\HR\UpdateHREmployeeRequest;
use App\Http\Resources\HR\HREmployeeEditResource;
use App\Http\Resources\Lookup\IdNameResource;
use App\Lookups\GenderLookup;
use App\Models\Employee\Employee;
use App\Models\Leave\LeavePolicy;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use App\Models\Lookup\Category;
use App\Models\Lookup\Country;
use App\Models\Lookup\JobTitle;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Organization\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
        $employee->loadMissing([
            'sponsorship',
            'user',
            'latestCurrentJobTitle.jobTitle',
            'latestCurrentLeavePolicy.policy',
            'latestCurrentAcademicRank.academicRank',
            'latestCurrentAdministrativeRank.administrativeRank',
        ]);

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
                'jobTitles' => $this->options(
                    JobTitle::query()
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                    $request,
                ),
                'leavePolicies' => $this->options(
                    LeavePolicy::query()
                        ->orderBy('name_en')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                    $request,
                ),
                'academicRanks' => $this->options(
                    AcademicRank::query()
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get(['id', 'name_en', 'name_ar']),
                    $request,
                ),
                'administrativeRanks' => $this->options(
                    AdministrativeRank::query()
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
        HREmployeeJobTitleTransferAction $jobTitleTransfer,
        HREmployeeLeavePolicyTransferAction $leavePolicyTransfer,
        HREmployeeRankTransferAction $rankTransfer,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        DB::transaction(function () use (
            $employee,
            $validated,
            $profileUpdate,
            $organizationTransfer,
            $jobTitleTransfer,
            $leavePolicyTransfer,
            $rankTransfer,
        ): void {
            $profilePayload = [
                ...Arr::except($validated, [
                    'organization_id',
                    'organization_start_date',
                    'job_title_id',
                    'job_title_effective_date',
                    'leave_policy_id',
                    'leave_policy_effective_date',
                    'rank_type',
                    'academic_rank_id',
                    'administrative_rank_id',
                    'rank_effective_date',
                ]),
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

            if (is_int($organizationId) && is_string($organizationStartDate)) {
                $currentSponsorship = $employee->sponsorship()->first();

                if ($currentSponsorship?->organization_id !== $organizationId) {
                    $organizationTransfer->handle(
                        $employee,
                        HREmployeeOrganizationTransferData::from([
                            'organization_id' => $organizationId,
                            'start_date' => $organizationStartDate,
                        ]),
                    );
                }
            }

            $jobTitleId = $validated['job_title_id'] ?? null;
            $jobTitleEffectiveDate = $validated['job_title_effective_date'] ?? null;
            $currentJobTitle = $employee->latestCurrentJobTitle()->first();

            if (
                is_int($jobTitleId)
                && is_string($jobTitleEffectiveDate)
                && (
                    $currentJobTitle === null
                    || $currentJobTitle->job_title_id !== $jobTitleId
                    || CarbonImmutable::parse($currentJobTitle->start_date)->toDateString() !== $jobTitleEffectiveDate
                )
            ) {
                $jobTitleTransfer->handle(
                    $employee,
                    HREmployeeJobTitleTransferData::from([
                        'job_title_id' => $jobTitleId,
                        'job_title_effective_date' => $jobTitleEffectiveDate,
                    ]),
                );
            }

            $leavePolicyId = $validated['leave_policy_id'] ?? null;
            $leavePolicyEffectiveDate = $validated['leave_policy_effective_date'] ?? null;
            $currentLeavePolicy = $employee->latestCurrentLeavePolicy()->first();

            if (
                is_int($leavePolicyId)
                && is_string($leavePolicyEffectiveDate)
                && (
                    $currentLeavePolicy === null
                    || $currentLeavePolicy->leave_policy_id !== $leavePolicyId
                    || CarbonImmutable::parse($currentLeavePolicy->start_date)->toDateString() !== $leavePolicyEffectiveDate
                )
            ) {
                $leavePolicyTransfer->handle(
                    $employee,
                    HREmployeeLeavePolicyTransferData::from([
                        'leave_policy_id' => $leavePolicyId,
                        'leave_policy_effective_date' => $leavePolicyEffectiveDate,
                    ]),
                );
            }

            $rankType = $validated['rank_type'] ?? null;
            $rankEffectiveDate = $validated['rank_effective_date'] ?? null;

            if (is_string($rankType) && is_string($rankEffectiveDate)) {
                $rankTransfer->handle(
                    $employee,
                    HREmployeeRankTransferData::from([
                        'rank_type' => $rankType,
                        'academic_rank_id' => $validated['academic_rank_id'] ?? null,
                        'administrative_rank_id' => $validated['administrative_rank_id'] ?? null,
                        'rank_effective_date' => $rankEffectiveDate,
                    ]),
                );
            }
        });

        $employeeNotification->handle($employee);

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
