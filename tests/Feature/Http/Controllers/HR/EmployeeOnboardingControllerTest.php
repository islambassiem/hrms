<?php

declare(strict_types=1);

use App\Enums\IdentityTypeEnum;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\Leave\LeavePolicy;
use App\Models\Lookup\Category;
use App\Models\Lookup\Country;
use App\Models\Lookup\Gender;
use App\Models\Lookup\IdentityType;
use App\Models\Lookup\JobTitle;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Organization\Organization;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

test('guests are redirected from the HR employee onboarding page', function (): void {
    $this->get(route('hr.employees.create'))
        ->assertRedirect(route('login'));
});

test('users without the HR permission cannot open the HR employee onboarding page', function (): void {
    $this->actingAs(User::factory()->create())
        ->get(route('hr.employees.create'))
        ->assertForbidden();
});

test('HR-authorized users receive database-backed onboarding form options', function (): void {
    $directDepartment = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
        'is_active' => true,
    ]);
    IdentityType::factory()->create([
        'id' => IdentityTypeEnum::NATIONAL_IDENTITY->value,
        'name_en' => 'National identity',
    ]);
    IdentityType::factory()->create([
        'id' => IdentityTypeEnum::IQAMA->value,
        'name_en' => 'Iqama',
    ]);
    IdentityType::factory()->create([
        'id' => IdentityTypeEnum::PASSPORT->value,
        'name_en' => 'Passport',
    ]);
    $leavePolicy = LeavePolicy::factory()->create([
        'name_en' => 'Annual Leave Policy',
        'name_ar' => 'سياسة الإجازة السنوية',
    ]);
    $user = hrUser();

    $this->actingAs($user)
        ->get(route('hr.employees.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/employees/create')
            ->has('formOptions.departments', 1)
            ->where('formOptions.departments.0.id', $directDepartment->id)
            ->has('formOptions.primaryIdentityTypes', 2)
            ->where('formOptions.iqamaIdentityTypeId', IdentityTypeEnum::IQAMA->value)
            ->has('formOptions.rankTypes', 2)
            ->where('formOptions.leavePolicies.0.name', 'Annual Leave Policy')
            ->where('formOptions.passportIdentityType.id', IdentityTypeEnum::PASSPORT->value),
        );
});

test('HR-authorized users can create an employee through the onboarding endpoint', function (): void {
    $gender = Gender::factory()->create();
    $country = Country::factory()->create(['is_active' => true]);
    $category = Category::factory()->create();
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
        'is_active' => true,
    ]);
    $jobTitle = JobTitle::factory()->create();
    $organization = Organization::factory()->create();
    $leavePolicy = LeavePolicy::factory()->create();
    IdentityType::factory()->create([
        'id' => IdentityTypeEnum::IQAMA->value,
        'name_en' => 'Iqama',
    ]);

    $this->actingAs(hrUser())
        ->post(route('hr.employees.store'), onboardingPayload(
            genderId: $gender->id,
            countryId: $country->id,
            categoryId: $category->id,
            departmentId: $department->id,
            jobTitleId: $jobTitle->id,
            organizationId: $organization->id,
            leavePolicyId: $leavePolicy->id,
        ))
        ->assertRedirect(route('hr.employees.create'));

    $employee = Employee::query()->where('employee_code', 'HR-ONBOARD-001')->firstOrFail();

    expect($employee->user)->not->toBeNull();
    $this->assertDatabaseHas('employee_identities', [
        'employee_id' => $employee->id,
        'identity_type_id' => IdentityTypeEnum::IQAMA->value,
        'identity_number' => '2000000001',
    ]);
    $this->assertDatabaseHas('employee_job_titles', [
        'employee_id' => $employee->id,
        'job_title_id' => $jobTitle->id,
    ]);
    $this->assertDatabaseHas('employee_organizations', [
        'employee_id' => $employee->id,
        'organization_id' => $organization->id,
        'end_date' => null,
    ]);
    $this->assertDatabaseHas('leave_employee_policies', [
        'employee_id' => $employee->id,
        'leave_policy_id' => $leavePolicy->id,
        'end_date' => null,
    ]);
});

test('the onboarding endpoint returns nested validation errors without creating an employee', function (): void {
    $user = hrUser();
    $userCount = User::query()->count();
    $employeeCount = Employee::query()->count();

    $this->actingAs($user)
        ->from(route('hr.employees.create'))
        ->post(route('hr.employees.store'), [])
        ->assertRedirect(route('hr.employees.create'))
        ->assertSessionHasErrors([
            'employee.employee_code',
            'employee.email',
            'identity.type',
            'job_title_id',
        ]);

    expect(User::query()->count())->toBe($userCount);
    expect(Employee::query()->count())->toBe($employeeCount);
});

function hrUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    return $user;
}

/**
 * @return array<string, mixed>
 */
function onboardingPayload(
    int $genderId,
    int $countryId,
    int $categoryId,
    int $departmentId,
    int $jobTitleId,
    int $organizationId,
    int $leavePolicyId,
): array {
    return [
        'employee' => [
            'employee_code' => 'HR-ONBOARD-001',
            'first_name_ar' => 'علي',
            'last_name_ar' => 'العتيبي',
            'first_name_en' => 'Ali',
            'last_name_en' => 'Alotaibi',
            'gender_id' => $genderId,
            'nationality_id' => $countryId,
            'category_id' => $categoryId,
            'department_id' => $departmentId,
            'email' => 'ali.alotaibi@example.test',
            'date_of_birth' => '1990-01-15',
            'joining_date' => '2020-09-01',
        ],
        'identity' => [
            'type' => IdentityTypeEnum::IQAMA->value,
            'identity_number' => '2000000001',
            'expiry_date' => '2030-01-15',
        ],
        'job_title_id' => $jobTitleId,
        'organization_id' => $organizationId,
        'leave_policy_id' => $leavePolicyId,
    ];
}
