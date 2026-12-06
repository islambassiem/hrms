import { Eye, FileText, Paperclip } from 'lucide-react';
import { useTranslation } from 'react-i18next';

import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { EmployeeDashboardIdentification } from '@/types';

import { formatDashboardDate } from './formatters';

type IdentificationDocumentsCardProps = {
    identifications: EmployeeDashboardIdentification[];
};

export function IdentificationDocumentsCard({
    identifications,
}: IdentificationDocumentsCardProps) {
    const { t, i18n } = useTranslation();

    return (
        <Card
            dir={i18n.dir()}
            className="border-border/80 bg-sidebar shadow-xs"
        >
            <CardHeader>
                <CardTitle>{t('Identification documents')}</CardTitle>
                <CardDescription>
                    {t('Personal identification and expiry dates')}
                </CardDescription>
            </CardHeader>
            <CardContent>
                {identifications.length === 0 ? (
                    <EmptyDocumentsState />
                ) : (
                    <dl className="divide-border divide-y">
                        {identifications.map((identification) => (
                            <div
                                key={identification.id}
                                className="flex flex-wrap items-center justify-between gap-4 py-3.5 first:pt-0 last:pb-0"
                            >
                                <div className="min-w-0">
                                    <dt className="text-foreground text-sm font-medium">
                                        {identification.type ??
                                            t('Identification document')}
                                    </dt>
                                </div>
                                <dd className="text-muted-foreground shrink-0 text-end text-xs font-medium">
                                    <span className="block">
                                        {t('Expires')}
                                    </span>
                                    <span className="text-foreground mt-0.5 block">
                                        {formatDashboardDate(
                                            identification.expiryDate,
                                            i18n.language,
                                        ) ?? t('No expiry date')}
                                    </span>
                                </dd>
                                {identification.attachments.length > 0 ? (
                                    <dd className="w-full sm:w-auto">
                                        <ul
                                            className="flex flex-wrap gap-2"
                                            aria-label={t(
                                                'Identification documents',
                                            )}
                                        >
                                            {identification.attachments.map(
                                                (attachment) => (
                                                    <li key={attachment.id}>
                                                        <a
                                                            href={
                                                                attachment.viewUrl
                                                            }
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="text-muted-foreground hover:text-foreground inline-flex items-center gap-1 text-xs font-medium"
                                                        >
                                                            <Paperclip
                                                                className="size-3"
                                                                aria-hidden="true"
                                                            />
                                                            <span className="max-w-28 truncate">
                                                                {
                                                                    attachment.name
                                                                }
                                                            </span>
                                                            <Eye
                                                                className="size-3"
                                                                aria-hidden="true"
                                                            />
                                                            <span className="sr-only">
                                                                {t(
                                                                    'View document',
                                                                )}
                                                            </span>
                                                        </a>
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    </dd>
                                ) : null}
                            </div>
                        ))}
                    </dl>
                )}
            </CardContent>
        </Card>
    );
}

function EmptyDocumentsState() {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col items-center gap-2 py-6 text-center">
            <div className="bg-muted text-muted-foreground flex size-10 items-center justify-center rounded-lg">
                <FileText className="size-5" />
            </div>
            <p className="text-foreground text-sm font-medium">
                {t('No identification documents')}
            </p>
            <p className="text-muted-foreground max-w-sm text-xs">
                {t(
                    'There are no identification documents recorded for your profile.',
                )}
            </p>
        </div>
    );
}
