import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { QualificationDetailsPage } from '@/components/qualification/qualification-details-page';
import { dashboard } from '@/routes/hr';
import { index as employeesIndex } from '@/routes/hr/employees';
import {
    edit,
    index as qualificationsIndex,
} from '@/routes/hr/employees/qualifications';
import type { HREmployeeQualificationShowPageProps } from '@/types';

export default function Show({
    employee,
    qualification,
}: HREmployeeQualificationShowPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Qualification details')} />
            <QualificationDetailsPage
                qualification={qualification}
                routes={{
                    edit: (currentQualification) =>
                        edit({
                            employee,
                            qualification: currentQualification,
                        }).url,
                    index: qualificationsIndex(employee).url,
                }}
            />
        </>
    );
}

Show.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employeesIndex() },
        { title: 'Qualifications', href: employeesIndex() },
        { title: 'Qualification details', href: employeesIndex() },
    ],
};
