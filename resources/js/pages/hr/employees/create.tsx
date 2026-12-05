import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HREmployeeOnboardingForm } from '@/components/hr/employee/hr-employee-onboarding-form';
import { create } from '@/routes/hr/employees';
import type { HREmployeeOnboardingCreatePageProps } from '@/types';

export default function CreateEmployee({
    formOptions,
}: HREmployeeOnboardingCreatePageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Add employee')} />
            <HREmployeeOnboardingForm options={formOptions} />
        </>
    );
}

CreateEmployee.layout = {
    breadcrumbs: [
        {
            title: 'Add employee',
            href: create(),
        },
    ],
};
