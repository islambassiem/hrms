import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HREmployeeIdentityForm } from '@/components/hr/employee/hr-employee-identities-page';
import { dashboard } from '@/routes/hr';
import {
    edit as editEmployee,
    index as employeesIndex,
} from '@/routes/hr/employees';
import {
    edit,
    index as identitiesIndex,
} from '@/routes/hr/employees/identities';
import type { HREmployeeIdentityEditPageProps } from '@/types';

export default function Edit(props: HREmployeeIdentityEditPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Edit identity')} />
            <HREmployeeIdentityForm {...props} />
        </>
    );
}

Edit.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employeesIndex() },
        { title: 'Edit employee', href: editEmployee(0) },
        { title: 'Employee identities', href: identitiesIndex(0) },
        { title: 'Edit identity', href: edit({ employee: 0, identity: 0 }) },
    ],
};
