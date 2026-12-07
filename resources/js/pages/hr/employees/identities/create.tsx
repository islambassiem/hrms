import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HREmployeeIdentityForm } from '@/components/hr/employee/hr-employee-identities-page';
import { dashboard } from '@/routes/hr';
import { edit, index as employeesIndex } from '@/routes/hr/employees';
import {
    create,
    index as identitiesIndex,
} from '@/routes/hr/employees/identities';
import type { HREmployeeIdentityCreatePageProps } from '@/types';

export default function Create(props: HREmployeeIdentityCreatePageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Add identity')} />
            <HREmployeeIdentityForm {...props} />
        </>
    );
}

Create.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employeesIndex() },
        { title: 'Edit employee', href: edit(0) },
        { title: 'Employee identities', href: identitiesIndex(0) },
        { title: 'Add identity', href: create(0) },
    ],
};
