import { Link, router } from '@inertiajs/react';
import { Filter, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import {
    HREmployeeDirectoryFilterSheet,
    type HREmployeeDirectoryFilterValues,
} from '@/components/hr/employee/hr-employee-directory-filter-sheet';
import { HREmployeeDirectoryList } from '@/components/hr/employee/hr-employee-directory-list';
import { Button } from '@/components/ui/button';
import {
    create as employeeCreateRoute,
    index as employeeDirectoryRoute,
} from '@/routes/hr/employees';
import type { HREmployeeDirectoryPageProps } from '@/types';

const emptyFilters: HREmployeeDirectoryFilterValues = {
    search: '',
    entityIds: [],
    departmentIds: [],
    genderIds: [],
    categoryIds: [],
    nationalityIds: [],
    scientificDegreeIds: [],
    sponsorshipIds: [],
    isActive: 'all',
    employmentStartDate: '',
    employmentEndDate: '',
};

export function HREmployeeDirectoryPage({
    employees,
    filterOptions,
    filters,
}: HREmployeeDirectoryPageProps) {
    const { i18n, t } = useTranslation();
    const [filterSheetOpen, setFilterSheetOpen] = useState(false);
    const [values, setValues] = useState<HREmployeeDirectoryFilterValues>(() =>
        toFilterValues(filters),
    );
    const hasAppliedFilters = hasFilters(filters);

    useEffect(() => {
        setValues(toFilterValues(filters));
    }, [filters]);

    const applyFilters = () => {
        router.get(employeeDirectoryRoute.url(), toQuery(values), {
            preserveScroll: true,
            replace: true,
        });
    };

    const clearFilters = () => {
        setValues(emptyFilters);
        router.get(
            employeeDirectoryRoute.url(),
            {},
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    return (
        <main
            dir={i18n.dir()}
            className="mx-auto flex w-full max-w-360 flex-col gap-6 p-4 sm:p-6"
        >
            <header className="flex flex-wrap items-start justify-between gap-4">
                <div className="space-y-1">
                    <h1 className="text-foreground text-xl font-semibold tracking-tight">
                        {t('Employees')}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        {t(
                            'Search and review employee records across the organization.',
                        )}
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button asChild>
                        <Link href={employeeCreateRoute()}>
                            <Plus className="size-4" aria-hidden="true" />
                            {t('Add employee')}
                        </Link>
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => setFilterSheetOpen(true)}
                    >
                        <Filter className="size-4" aria-hidden="true" />
                        {t('Filter employees')}
                    </Button>
                </div>
            </header>

            <HREmployeeDirectoryList
                employees={employees.data}
                hasAppliedFilters={hasAppliedFilters}
                links={employees.links}
                meta={employees.meta}
            />

            <HREmployeeDirectoryFilterSheet
                filterOptions={filterOptions}
                open={filterSheetOpen}
                onOpenChange={setFilterSheetOpen}
                values={values}
                onValuesChange={(update) => setValues(update)}
                onApply={applyFilters}
                onClear={clearFilters}
            />
        </main>
    );
}

function toFilterValues(
    filters: HREmployeeDirectoryPageProps['filters'],
): HREmployeeDirectoryFilterValues {
    return {
        search: filters.search ?? '',
        entityIds: filters.entityIds,
        departmentIds: filters.departmentIds,
        genderIds: filters.genderIds,
        categoryIds: filters.categoryIds,
        nationalityIds: filters.nationalityIds,
        scientificDegreeIds: filters.scientificDegreeIds,
        sponsorshipIds: filters.sponsorshipIds,
        isActive:
            filters.isActive === null
                ? 'all'
                : filters.isActive
                  ? 'active'
                  : 'inactive',
        employmentStartDate: filters.employmentStartDate ?? '',
        employmentEndDate: filters.employmentEndDate ?? '',
    };
}

function toQuery(
    values: HREmployeeDirectoryFilterValues,
): Record<string, string | number | number[]> {
    const query: Record<string, string | number | number[]> = {};

    if (values.search.trim()) query.search = values.search.trim();
    if (values.entityIds.length > 0) query.entity_ids = values.entityIds;
    if (values.departmentIds.length > 0)
        query.department_ids = values.departmentIds;
    if (values.genderIds.length > 0) query.gender_ids = values.genderIds;
    if (values.categoryIds.length > 0) query.category_ids = values.categoryIds;
    if (values.nationalityIds.length > 0)
        query.nationality_ids = values.nationalityIds;
    if (values.scientificDegreeIds.length > 0) {
        query.scientific_degree_ids = values.scientificDegreeIds;
    }
    if (values.sponsorshipIds.length > 0) {
        query.sponsorship_ids = values.sponsorshipIds;
    }
    if (values.isActive === 'active') query.is_active = 1;
    if (values.isActive === 'inactive') query.is_active = 0;
    if (values.employmentStartDate) {
        query.employment_start_date = values.employmentStartDate;
    }
    if (values.employmentEndDate) {
        query.employment_end_date = values.employmentEndDate;
    }

    return query;
}

function hasFilters(filters: HREmployeeDirectoryPageProps['filters']): boolean {
    return Boolean(
        filters.search ||
        filters.entityIds.length > 0 ||
        filters.departmentIds.length > 0 ||
        filters.genderIds.length > 0 ||
        filters.categoryIds.length > 0 ||
        filters.nationalityIds.length > 0 ||
        filters.scientificDegreeIds.length > 0 ||
        filters.sponsorshipIds.length > 0 ||
        filters.isActive !== null ||
        filters.employmentStartDate ||
        filters.employmentEndDate,
    );
}
