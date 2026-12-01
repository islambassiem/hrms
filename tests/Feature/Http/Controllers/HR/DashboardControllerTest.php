<?php

declare(strict_types=1);

use App\Enums\DepartmentTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\Lookup\Department;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

test('guests are redirected from the HR dashboard', function (): void {
    $this->get(route('hr.dashboard'))
        ->assertRedirect(route('login'));
});

test('users without the HR permission cannot open the HR dashboard', function (): void {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('hr.dashboard'))
        ->assertForbidden();
});

test('HR-authorized users receive Group scope and Entity options', function (): void {
    $laterEntity = Department::factory()->create([
        'type' => DepartmentTypeEnum::ENTITY->value,
        'sort_order' => 20,
        'name_en' => 'Later Entity',
        'name_ar' => 'الكيان المتأخر',
    ]);
    $firstEntity = Department::factory()->create([
        'type' => DepartmentTypeEnum::ENTITY->value,
        'sort_order' => 10,
        'name_en' => 'First Entity',
        'name_ar' => 'الكيان الأول',
    ]);
    Department::factory()->create([
        'type' => DepartmentTypeEnum::DEPARTMENT->value,
    ]);
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($user)
        ->get(route('hr.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/dashboard')
            ->where('hrDashboard.companyScope.selected.kind', 'group')
            ->has('hrDashboard.companyScope.options', 3)
            ->where('hrDashboard.companyScope.options.0.kind', 'group')
            ->where('hrDashboard.companyScope.options.1.entityId', $firstEntity->id)
            ->where('hrDashboard.companyScope.options.2.entityId', $laterEntity->id)
            ->where('hrDashboard.metrics.pendingRequests', 0)
            ->where('hrDashboard.metrics.employeesAwayToday', 0)
            ->where('hrDashboard.metrics.newRequests', 0)
            ->where('hrDashboard.metrics.totalActiveEmployees.total', 0)
            ->where('hrDashboard.actionCenter.status', 'available')
            ->has('hrDashboard.actionCenter.requests', 0)
            ->where('hrDashboard.upcomingLeaves.status', 'available')
            ->has('hrDashboard.upcomingLeaves.items', 0)
            ->where('hrDashboard.recentQualifications.status', 'available')
            ->has('hrDashboard.recentQualifications.items', 0)
            ->where('hrDashboard.requestsBreakdown.status', 'available')
            ->has('hrDashboard.requestsBreakdown.items', 5)
            ->where('hrDashboard.companyComparison.status', 'available')
            ->where('hrDashboard.companyComparison.presentation', 'comparison')
            ->has('hrDashboard.companyComparison.items', 2),
        );
});

test('HR-authorized users can select an Entity scope', function (): void {
    $entity = Department::factory()->create([
        'type' => DepartmentTypeEnum::ENTITY->value,
    ]);
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($user)
        ->get(route('hr.dashboard', ['entity_id' => $entity->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/dashboard')
            ->where('hrDashboard.companyScope.selected.kind', 'entity')
            ->where('hrDashboard.companyScope.selected.entityId', $entity->id),
        );
});

test('the HR dashboard rejects a non-Entity Department scope', function (): void {
    $department = Department::factory()->create([
        'type' => DepartmentTypeEnum::DEPARTMENT->value,
    ]);
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'));

    $this->actingAs($user)
        ->get(route('hr.dashboard', ['entity_id' => $department->id]))
        ->assertRedirect()
        ->assertSessionHasErrors('entity_id');
});
