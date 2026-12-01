<?php

declare(strict_types=1);

namespace App\Queries\HR;

use App\Data\HR\HRDashboardFiltersData;
use App\Enums\DepartmentTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\Department;
use Illuminate\Database\Eloquent\Builder;

final class HRDashboardEmployeeScopeQuery
{
    /**
     * @return Builder<Department>
     */
    public function entities(): Builder
    {
        return Department::query()
            ->where('type', DepartmentTypeEnum::ENTITY->value)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return Builder<Employee>
     */
    public function activeEmployees(HRDashboardFiltersData $filters): Builder
    {
        return Employee::query()
            ->where('is_active', true)
            ->whereIn('department_id', $this->scopeEntityIds($filters));
    }

    /**
     * @return Builder<Employee>
     */
    public function activeEmployeeIds(HRDashboardFiltersData $filters): Builder
    {
        return $this->activeEmployees($filters)
            ->select('employees.id');
    }

    /**
     * @return Builder<Department>
     */
    private function scopeEntityIds(HRDashboardFiltersData $filters): Builder
    {
        return Department::query()
            ->select('id')
            ->where('type', DepartmentTypeEnum::ENTITY->value)
            ->when(
                $filters->entityId,
                static fn (Builder $query, int $entityId): Builder => $query
                    ->whereKey($entityId),
            );
    }
}
