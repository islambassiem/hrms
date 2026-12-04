<?php

declare(strict_types=1);

use App\Enums\OrganizationalUnitTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeOrganization;
use App\Models\Lookup\Category;
use App\Models\Lookup\Country;
use App\Models\Lookup\Gender;
use App\Models\Lookup\OrganizationalUnit;
use App\Models\Lookup\ScientificDegree;
use App\Models\Organization\Organization;
use App\Models\Qualifications\Qualification;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();
});

test('guests are redirected from the HR employee directory', function (): void {
    $this->get(route('hr.employees.index'))
        ->assertRedirect(route('login'));
});

test('users without HR permission cannot view the HR employee directory', function (): void {
    $employee = Employee::factory()->create();
    $user = User::query()->findOrFail($employee->user_id);

    $this->actingAs($user)
        ->get(route('hr.employees.index'))
        ->assertForbidden();
});

test('authorized HR users receive paginated directory data and selected filters', function (): void {
    $entity = Organization::factory()->create([
        'name_en' => 'Inaya Medical Colleges',
        'name_ar' => 'كليات العناية الطبية',
    ]);
    $department = OrganizationalUnit::factory()->create([
        'organization_id' => $entity->id,
        'name_en' => 'Admissions',
        'name_ar' => 'القبول',
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $gender = Gender::factory()->create(['name_en' => 'Female', 'name_ar' => 'أنثى']);
    $category = Category::factory()->create();
    $nationality = Country::factory()->create(['is_active' => true]);
    $scientificDegree = ScientificDegree::factory()->create();
    $sponsorship = Organization::factory()->create();
    $employee = Employee::factory()->create([
        'category_id' => $category->id,
        'department_id' => $entity->id,
        'employee_code' => 'HR-2001',
        'first_name_en' => 'Nora',
        'gender_id' => $gender->id,
        'is_active' => true,
        'last_name_en' => 'Employee',
        'middle_name_en' => null,
        'nationality_id' => $nationality->id,
        'third_name_en' => null,
    ]);
    $employee->user()->update(['email' => 'nora.employee@college.test']);
    Qualification::factory()->create([
        'employee_id' => $employee->id,
        'scientific_degree_id' => $scientificDegree->id,
    ]);
    EmployeeOrganization::factory()->create([
        'employee_id' => $employee->id,
        'organization_id' => $sponsorship->id,
        'end_date' => null,
    ]);
    $hrUser = User::factory()->create();
    $hrUser->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($hrUser)
        ->get(route('hr.employees.index', [
            'entity_ids' => [$entity->id],
            'gender_ids' => [$gender->id],
            'scientific_degree_ids' => [$scientificDegree->id],
            'sponsorship_ids' => [$sponsorship->id],
            'is_active' => 1,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/employees/index', false)
            ->where('filters.entityIds', [$entity->id])
            ->where('filters.genderIds', [$gender->id])
            ->where('filters.scientificDegreeIds', [$scientificDegree->id])
            ->where('filters.sponsorshipIds', [$sponsorship->id])
            ->where('filters.isActive', true)
            ->has('filterOptions.entities', 2)
            ->where('filterOptions.entities.0.id', $entity->id)
            ->where('filterOptions.departments.0.id', $department->id)
            ->has('filterOptions.scientificDegrees', 1)
            ->where('filterOptions.scientificDegrees.0.id', $scientificDegree->id)
            ->has('filterOptions.sponsorships', 1)
            ->where('filterOptions.sponsorships.0.id', $sponsorship->id)
            ->has('employees.data', 1)
            ->where('employees.data.0.id', $employee->id)
            ->where('employees.data.0.officialEmail', 'nora.employee@college.test')
            ->where('employees.meta.total', 1),
        );
})->skip();

test('the HR employee directory rejects unknown qualification and sponsorship filters', function (): void {
    $hrUser = User::factory()->create();
    $hrUser->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($hrUser)
        ->get(route('hr.employees.index', [
            'scientific_degree_ids' => [PHP_INT_MAX],
            'sponsorship_ids' => [PHP_INT_MAX],
        ]))
        ->assertSessionHasErrors([
            'scientific_degree_ids.0',
            'sponsorship_ids.0',
        ]);
});

test('the HR employee directory rejects a non Entity department submitted as an Entity filter', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $hrUser = User::factory()->create();
    $hrUser->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($hrUser)
        ->get(route('hr.employees.index', ['entity_ids' => [$department->id]]))
        ->assertSessionHasErrors('entity_ids.0');
});
