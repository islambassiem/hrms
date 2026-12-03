import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HREmployeeDirectoryPage } from '@/components/hr/employee/hr-employee-directory-page';
import { dashboard } from '@/routes/hr';
import { index as employees } from '@/routes/hr/employees';
import type { HREmployeeDirectoryPageProps } from '@/types';

export default function Index(props: HREmployeeDirectoryPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Employees')} />
            <HREmployeeDirectoryPage {...props} />
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employees() },
    ],
};
