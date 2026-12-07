<?php

declare(strict_types=1);

use App\Enums\EmployeeRankTypeEnum;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeJobTitle;
use App\Models\Employee\EmployeeOrganization;
use App\Models\Employee\EmployeeRank;
use App\Models\Leave\EmployeeLeavePolicy;
use App\Models\Leave\LeavePolicy;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\AdministrativeRank;
use App\Models\Lookup\JobTitle;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Organization\Organization;
use App\Models\User;
use App\Notifications\Employee\EmployeeRecordUpdatedNotification;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();
});

test('guests are redirected from the HR employee edit page', function (): void {
    $employee = Employee::factory()->create();

    $this->get(route('hr.employees.edit', $employee))
        ->assertRedirect(route('login'));

    $this->patch(route('hr.employees.update', $employee))
        ->assertRedirect(route('login'));
});

test('users without HR permission cannot view the HR employee edit page', function (): void {
    $employee = Employee::factory()->create();
    $user = User::query()->findOrFail($employee->user_id);

    $this->actingAs($user)
        ->get(route('hr.employees.edit', $employee))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('hr.employees.update', $employee))
        ->assertForbidden();
});

test('authorized HR users receive a typed employee edit contract and database-backed options', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'name_en' => 'Clinical Affairs',
        'name_ar' => 'الشؤون السريرية',
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
        'is_active' => true,
    ]);
    $organization = Organization::factory()->create([
        'name_en' => 'Inaya Medical Colleges',
        'name_ar' => 'كليات العناية الطبية',
    ]);
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'employee_code' => '500123',
        'joining_date' => '2020-09-01',
    ]);
    EmployeeOrganization::factory()->create([
        'employee_id' => $employee->id,
        'organization_id' => $organization->id,
        'start_date' => '2020-09-01',
        'end_date' => null,
    ]);
    $hrUser = User::factory()->create();
    $hrUser->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($hrUser)
        ->get(route('hr.employees.edit', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/employees/edit', false)
            ->where('employee.id', $employee->id)
            ->where('employee.profile.employeeCode', '500123')
            ->where('employee.profile.departmentId', $department->id)
            ->where('employee.profile.officialEmail', $employee->user()->firstOrFail()->email)
            ->where('employee.sponsorship.organizationId', $organization->id)
            ->where('employee.sponsorship.startDate', '2020-09-01')
            ->has('formOptions.departments')
            ->has('formOptions.genders')
            ->has('formOptions.categories')
            ->has('formOptions.nationalities')
            ->has('formOptions.organizations')
            ->has('formOptions.jobTitles')
            ->has('formOptions.leavePolicies')
            ->has('formOptions.academicRanks')
            ->has('formOptions.administrativeRanks')
            ->has('formOptions.managers'),
        );
});

test('authorized HR users can record an employee rank successor through the edit route', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
        'is_active' => true,
    ]);
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'joining_date' => '2020-09-01',
    ]);
    $previousRank = AcademicRank::factory()->create();
    $nextRank = AcademicRank::factory()->create();
    $currentRank = EmployeeRank::factory()->create([
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC,
        'academic_rank_id' => $previousRank->id,
        'administrative_rank_id' => null,
        'start_date' => '2024-01-01',
        'end_date' => null,
    ]);
    $hrUser = User::factory()->create();
    $hrUser->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));
    Notification::fake();

    $this->actingAs($hrUser)
        ->patch(route('hr.employees.update', $employee), employeeUpdatePayload($employee, [
            'rank_type' => 'academic',
            'academic_rank_id' => $nextRank->id,
            'rank_effective_date' => '2025-01-01',
        ]))
        ->assertRedirect(route('hr.employees.edit', $employee))
        ->assertInertiaFlash('toast.type', 'success');

    expect($currentRank->refresh()->end_date?->toDateString())->toBe('2024-12-31');

    expect(EmployeeRank::query()
        ->where('employee_id', $employee->id)
        ->where('type', 'academic')
        ->where('academic_rank_id', $nextRank->id)
        ->whereNull('end_date')
        ->sole()
        ->start_date
        ->toDateString())->toBe('2025-01-01');

    Notification::assertSentTo(
        $employee->user()->firstOrFail(),
        EmployeeRecordUpdatedNotification::class,
    );
});

test('the HR employee update route rejects rank fields that do not match their rank type', function (): void {
    $employee = Employee::factory()->create();
    $hrUser = User::factory()->create();
    $hrUser->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($hrUser)
        ->patch(route('hr.employees.update', $employee), employeeUpdatePayload($employee, [
            'rank_type' => 'academic',
            'administrative_rank_id' => AdministrativeRank::factory()->create()->id,
            'rank_effective_date' => '2025-01-01',
        ]))
        ->assertSessionHasErrors(['academic_rank_id', 'administrative_rank_id']);

    expect(EmployeeRank::query()
        ->where('employee_id', $employee->id)
        ->exists())->toBeFalse();
});

test('authorized HR users can update an employee and transfer their organization', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
        'is_active' => true,
    ]);
    $previousOrganization = Organization::factory()->create();
    $nextOrganization = Organization::factory()->create();
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'joining_date' => '2020-09-01',
        'is_active' => true,
    ]);
    $currentSponsorship = EmployeeOrganization::factory()->create([
        'employee_id' => $employee->id,
        'organization_id' => $previousOrganization->id,
        'start_date' => '2020-09-01',
        'end_date' => null,
    ]);
    $previousJobTitle = JobTitle::factory()->create();
    $nextJobTitle = JobTitle::factory()->create();
    $currentJobTitle = EmployeeJobTitle::factory()->create([
        'employee_id' => $employee->id,
        'job_title_id' => $previousJobTitle->id,
        'start_date' => '2020-09-01',
        'end_date' => null,
    ]);
    $previousLeavePolicy = LeavePolicy::factory()->create();
    $nextLeavePolicy = LeavePolicy::factory()->create();
    $currentLeavePolicy = EmployeeLeavePolicy::factory()->create([
        'employee_id' => $employee->id,
        'leave_policy_id' => $previousLeavePolicy->id,
        'start_date' => '2020-09-01',
        'end_date' => null,
    ]);
    $hrUser = User::factory()->create();
    $hrUser->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));
    Notification::fake();

    $this->actingAs($hrUser)
        ->patch(route('hr.employees.update', $employee), employeeUpdatePayload($employee, [
            'department_id' => $department->id,
            'first_name_en' => 'Updated',
            'joining_date' => '2020-09-01',
            'organization_id' => $nextOrganization->id,
            'organization_start_date' => '2025-06-01',
            'job_title_id' => $nextJobTitle->id,
            'job_title_effective_date' => '2025-06-01',
            'leave_policy_id' => $nextLeavePolicy->id,
            'leave_policy_effective_date' => '2025-06-01',
            'official_email' => 'updated.official@example.test',
        ]))
        ->assertRedirect(route('hr.employees.edit', $employee))
        ->assertInertiaFlash('toast.type', 'success')
        ->assertInertiaFlash('toast.message', __('Employee updated successfully'));

    expect($employee->refresh()->first_name_en)->toBe('Updated')
        ->and($employee->is_active)->toBe(1)
        ->and($currentSponsorship->refresh()->end_date?->toDateString())->toBe('2025-05-31');

    expect($employee->user()->firstOrFail()->email)->toBe('updated.official@example.test')
        ->and($currentJobTitle->refresh()->end_date?->toDateString())->toBe('2025-05-31')
        ->and($currentLeavePolicy->refresh()->end_date?->toDateString())->toBe('2025-05-31');

    $successor = EmployeeOrganization::query()
        ->where('employee_id', $employee->id)
        ->where('organization_id', $nextOrganization->id)
        ->whereNull('end_date')
        ->sole();

    expect($successor->start_date->toDateString())->toBe('2025-06-01');

    expect(EmployeeJobTitle::query()
        ->where('employee_id', $employee->id)
        ->where('job_title_id', $nextJobTitle->id)
        ->whereNull('end_date')
        ->sole()
        ->start_date
        ->toDateString())->toBe('2025-06-01');

    expect(EmployeeLeavePolicy::query()
        ->where('employee_id', $employee->id)
        ->where('leave_policy_id', $nextLeavePolicy->id)
        ->whereNull('end_date')
        ->sole()
        ->start_date
        ->toDateString())->toBe('2025-06-01');

    Notification::assertSentTo(
        $employee->user()->firstOrFail(),
        EmployeeRecordUpdatedNotification::class,
    );
});

test('the HR employee update route rejects browser-provided active status', function (): void {
    $employee = Employee::factory()->create(['is_active' => true]);
    $hrUser = User::factory()->create();
    $hrUser->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($hrUser)
        ->patch(route('hr.employees.update', $employee), employeeUpdatePayload($employee, [
            'is_active' => false,
        ]))
        ->assertSessionHasErrors('is_active');

    expect($employee->refresh()->is_active)->toBe(1);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function employeeUpdatePayload(Employee $employee, array $overrides = []): array
{
    return [
        'head_id' => $employee->head_id,
        'employee_code' => $employee->employee_code,
        'first_name_ar' => $employee->first_name_ar,
        'middle_name_ar' => $employee->middle_name_ar,
        'third_name_ar' => $employee->third_name_ar,
        'last_name_ar' => $employee->last_name_ar,
        'first_name_en' => $employee->first_name_en,
        'middle_name_en' => $employee->middle_name_en,
        'third_name_en' => $employee->third_name_en,
        'last_name_en' => $employee->last_name_en,
        'gender_id' => $employee->gender_id,
        'nationality_id' => $employee->nationality_id,
        'category_id' => $employee->category_id,
        'department_id' => $employee->department_id,
        'email' => $employee->email,
        'official_email' => $employee->user()->firstOrFail()->email,
        'phone' => $employee->phone,
        'date_of_birth' => $employee->date_of_birth?->toDateString(),
        'joining_date' => $employee->joining_date?->toDateString(),
        'leaving_date' => $employee->leaving_date?->toDateString(),
        'home_telephone_number' => $employee->home_telephone_number,
        'home_country_identity' => $employee->home_country_identity,
        'blood_type' => $employee->blood_type,
        ...$overrides,
    ];
}
