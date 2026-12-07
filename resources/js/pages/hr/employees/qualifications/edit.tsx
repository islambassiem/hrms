import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { QualificationForm } from '@/components/qualification/qualification-form';
import { dashboard } from '@/routes/hr';
import { index as employeesIndex } from '@/routes/hr/employees';
import {
    index as qualificationsIndex,
    update,
} from '@/routes/hr/employees/qualifications';
import qualificationAttachments from '@/routes/hr/employees/qualifications/attachments';
import type { HREmployeeQualificationEditPageProps } from '@/types';

export default function Edit({
    employee,
    qualification,
    props,
}: HREmployeeQualificationEditPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Edit qualification')} />
            <QualificationForm
                mode="edit"
                qualification={qualification}
                options={props}
                context="hr"
                routes={{
                    attachmentDestroy: (currentQualification, attachment) =>
                        qualificationAttachments.destroy({
                            employee,
                            qualification: currentQualification,
                            media: attachment,
                        }).url,
                    attachmentStore: (currentQualification) =>
                        qualificationAttachments.store({
                            employee,
                            qualification: currentQualification,
                        }).url,
                    index: qualificationsIndex(employee).url,
                    update: (currentQualification) =>
                        update({
                            employee,
                            qualification: currentQualification,
                        }).url,
                }}
            />
        </>
    );
}

Edit.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employeesIndex() },
        { title: 'Qualifications', href: employeesIndex() },
        { title: 'Edit qualification', href: employeesIndex() },
    ],
};
