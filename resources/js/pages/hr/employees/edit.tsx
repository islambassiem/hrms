import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HREmployeeEditForm } from '@/components/hr/employee/hr-employee-edit-form';
import { dashboard } from '@/routes/hr';
import { edit, index as employees } from '@/routes/hr/employees';
import type { HREmployeeEditPageProps } from '@/types';

export default function Edit(props: HREmployeeEditPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Edit employee')} />
            <HREmployeeEditForm {...props} />
        </>
    );
}

Edit.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employees() },
        { title: 'Edit employee', href: edit(0) },
    ],
};
