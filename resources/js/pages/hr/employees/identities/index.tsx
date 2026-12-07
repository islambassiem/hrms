import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HREmployeeIdentitiesIndexPage } from '@/components/hr/employee/hr-employee-identities-page';
import { dashboard } from '@/routes/hr';
import { edit, index as employeesIndex } from '@/routes/hr/employees';
import { index as identitiesIndex } from '@/routes/hr/employees/identities';
import type { HREmployeeIdentityIndexPageProps } from '@/types';

export default function Index(props: HREmployeeIdentityIndexPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Employee identities')} />
            <HREmployeeIdentitiesIndexPage {...props} />
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employeesIndex() },
        { title: 'Edit employee', href: edit(0) },
        { title: 'Employee identities', href: identitiesIndex(0) },
    ],
};
