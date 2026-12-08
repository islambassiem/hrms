import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HRLeaveRequestDetailsPage } from '@/components/hr/leave/hr-leave-request-details-page';
import { dashboard } from '@/routes/hr';
import { index as leaves, show as leave } from '@/routes/hr/leaves';
import type { HRLeaveDetailPageProps } from '@/types';

export default function Show(props: HRLeaveDetailPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Leave request details')} />
            <HRLeaveRequestDetailsPage {...props} />
        </>
    );
}

Show.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Leave Requests', href: leaves() },
        { title: 'Leave request details', href: leave(0) },
    ],
};
