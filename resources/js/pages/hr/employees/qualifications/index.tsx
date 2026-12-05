import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { QualificationIndexPage } from '@/components/qualification/qualification-index-page';
import { dashboard } from '@/routes/hr';
import { index as employeesIndex } from '@/routes/hr/employees';
import { create, show } from '@/routes/hr/employees/qualifications';
import type { HREmployeeQualificationIndexPageProps } from '@/types';

export default function Index({
    employee,
    qualifications,
}: HREmployeeQualificationIndexPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Qualifications')} />
            <QualificationIndexPage
                qualifications={qualifications.data}
                canCreate
                context="hr"
                routes={{
                    create: create(employee).url,
                    show: (qualification) =>
                        show({ employee, qualification }).url,
                }}
            />
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employeesIndex() },
        { title: 'Qualifications', href: employeesIndex() },
    ],
};
