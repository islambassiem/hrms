import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HREmployeeAddressForm } from '@/components/hr/employee/hr-employee-address-form';
import { dashboard } from '@/routes/hr';
import { edit, index as employeesIndex } from '@/routes/hr/employees';
import { edit as editAddress } from '@/routes/hr/employees/address';
import type { HREmployeeAddressPageProps } from '@/types';

export default function Edit(props: HREmployeeAddressPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Employee address')} />
            <HREmployeeAddressForm {...props} />
        </>
    );
}

Edit.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Employees', href: employeesIndex() },
        { title: 'Edit employee', href: edit(0) },
        { title: 'Employee address', href: editAddress(0) },
    ],
};
