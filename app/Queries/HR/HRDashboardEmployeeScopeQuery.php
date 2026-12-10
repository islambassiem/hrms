<?php

declare(strict_types=1);

namespace App\Queries\HR;

use App\Data\HR\HRDashboardFiltersData;
use App\Models\Employee\Employee;
use App\Models\Organization\Organization;
use Illuminate\Database\Eloquent\Builder;

final class HRDashboardEmployeeScopeQuery
{
    /**
     * @return Builder<Organization>
     */
    public function entities(): Builder
    {
        return Organization::query()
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
            ->when(
                $filters->entityId !== null,
                fn ($query) => $query->whereHas(
                    'sponsorship',
                    fn ($query) => $query->where('organization_id', $filters->entityId))
            );
    }

    /**
     * @return Builder<Employee>
     */
    public function activeEmployeeIds(HRDashboardFiltersData $filters): Builder
    {
        return $this->activeEmployees($filters)
            ->select('employees.id');
    }
}
