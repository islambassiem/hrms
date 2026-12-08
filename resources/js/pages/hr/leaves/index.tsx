import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HRLeaveRequestIndexPage } from '@/components/hr/leave/hr-leave-request-index-page';
import { dashboard } from '@/routes/hr';
import { index as leaves } from '@/routes/hr/leaves';
import type { HRLeaveIndexPageProps } from '@/types';

export default function Index(props: HRLeaveIndexPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Leave Requests')} />
            <HRLeaveRequestIndexPage {...props} />
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Leave Requests', href: leaves() },
    ],
};
