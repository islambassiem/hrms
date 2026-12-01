import { Head, router } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { HRPersonnelDashboard } from '@/components/hr/hr-personnel-dashboard';
import { dashboard } from '@/routes/hr';
import type {
    HRCompanyScopeOption,
    HRDashboardPageProps,
} from '@/types/hr-dashboard';

export default function Dashboard({
    hrDashboard = null,
}: HRDashboardPageProps) {
    const { t } = useTranslation();

    const changeCompanyScope = (scope: HRCompanyScopeOption) => {
        router.get(
            dashboard.url(),
            scope.kind === 'entity' ? { entity_id: scope.entityId } : {},
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    return (
        <>
            <Head title={t('HR Personnel Dashboard')} />
            <HRPersonnelDashboard
                data={hrDashboard}
                onCompanyScopeChange={changeCompanyScope}
            />
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'HR Dashboard',
            href: dashboard(),
        },
    ],
};
