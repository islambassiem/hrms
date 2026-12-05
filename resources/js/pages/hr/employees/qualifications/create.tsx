import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { QualificationForm } from '@/components/qualification/qualification-form';
import { dashboard } from '@/routes/hr';
import { index as employeesIndex } from '@/routes/hr/employees';
import {
    index as qualificationsIndex,
    store,
} from '@/routes/hr/employees/qualifications';
import type { HREmployeeQualificationCreatePageProps } from '@/types';

export default function Create({
    employee,
    props,
}: HREmployeeQualificationCreatePageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Create qualification')} />
            <QualificationForm
                mode="create"
                options={props}
                context="hr"
                routes={{
                    index: qualificationsIndex(employee).url,
                    store: store(employee).url,
                }}
            />
        </>
    );
}

Create.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employeesIndex() },
        { title: 'Qualifications', href: employeesIndex() },
        { title: 'Create qualification', href: employeesIndex() },
    ],
};
