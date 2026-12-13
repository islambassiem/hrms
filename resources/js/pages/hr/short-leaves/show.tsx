import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HRShortLeaveRequestDetailsPage } from '@/components/hr/short-leave/hr-short-leave-request-details-page';
import { dashboard } from '@/routes/hr';
import {
    index as shortLeaves,
    show as shortLeave,
} from '@/routes/hr/short-leaves';
import type { HRShortLeaveDetailPageProps } from '@/types';

export default function Show(props: HRShortLeaveDetailPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Short Leave request details')} />
            <HRShortLeaveRequestDetailsPage {...props} />
        </>
    );
}

Show.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Short Leave Requests', href: shortLeaves() },
        { title: 'Short Leave request details', href: shortLeave(0) },
    ],
};
