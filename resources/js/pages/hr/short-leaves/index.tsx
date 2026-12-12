import { Head } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HRShortLeaveRequestIndexPage } from '@/components/hr/short-leave/hr-short-leave-request-index-page';
import { dashboard } from '@/routes/hr';
import { index as shortLeaves } from '@/routes/hr/short-leaves';
import type { HRShortLeaveIndexPageProps } from '@/types';

export default function Index(props: HRShortLeaveIndexPageProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Short Leave Requests')} />
            <HRShortLeaveRequestIndexPage {...props} />
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        { title: 'HR Dashboard', href: dashboard() },
        { title: 'Short Leave Requests', href: shortLeaves() },
    ],
};
