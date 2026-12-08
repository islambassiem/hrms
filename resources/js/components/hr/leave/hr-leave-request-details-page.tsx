import { Link, useForm } from '@inertiajs/react';
import { Check, Download, FileText, MoveLeft, X } from 'lucide-react';
import { useState, type ReactNode } from 'react';
import { useTranslation } from 'react-i18next';

import { AppPage } from '@/components/app-page';
import {
    formatLeaveDate,
    formatLeaveNumber,
    leaveRequestStatusTone,
} from '@/components/leave/leave-formatters';
import { StatusBadge } from '@/components/leave/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    decision as leaveDecisionRoute,
    index as leaveRequestsRoute,
} from '@/routes/hr/leaves';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import type { HRLeaveDetailPageProps } from '@/types';

export function HRLeaveRequestDetailsPage({
    leaveRequest,
}: HRLeaveDetailPageProps) {
    const { i18n, t } = useTranslation();
    const [dialogOpen, setDialogOpen] = useState(false);
    const form = useForm<{
        action: 'approved' | 'rejected';
        comment: string;
    }>({
        action: 'approved',
        comment: '',
    });

    const openDecisionDialog = (action: 'approved' | 'rejected') => {
        form.setData('action', action);
        form.clearErrors();
        setDialogOpen(true);
    };

    const submitDecision = () => {
        form.patch(leaveDecisionRoute(leaveRequest.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                setDialogOpen(false);
            },
        });
    };

    return (
        <AppPage dir={i18n.dir()}>
            <header className="flex flex-wrap items-start justify-between gap-4">
                <div className="space-y-1">
                    <h1 className="text-foreground text-xl font-semibold tracking-tight">
                        {t('Leave request details')}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        {leaveRequest.employee?.name ?? t('Not available')}
                    </p>
                </div>
                <Button asChild variant="outline">
                    <Link href={leaveRequestsRoute()}>
                        <MoveLeft
                            className="size-4 rtl:rotate-180"
                            aria-hidden="true"
                        />
                        {t('Back to Leave requests')}
                    </Link>
                </Button>
            </header>

            <Card className="border-border/80 bg-sidebar shadow-xs">
                <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-4">
                    <div>
                        <CardTitle>
                            {leaveRequest.leaveType?.label ??
                                t('Not available')}
                        </CardTitle>
                        <CardDescription className="mt-1">
                            {t('Submitted {{date}}', {
                                date: formatLeaveDate(
                                    leaveRequest.submittedDate,
                                    i18n.language,
                                ),
                            })}
                        </CardDescription>
                    </div>
                    <StatusBadge
                        tone={leaveRequestStatusTone(leaveRequest.status)}
                    >
                        {t(`Leave status ${leaveRequest.status}`)}
                    </StatusBadge>
                </CardHeader>
                <CardContent>
                    <dl className="grid gap-5 text-sm sm:grid-cols-2 xl:grid-cols-4">
                        <Detail label={t('Employee')}>
                            {leaveRequest.employee?.name ?? t('Not available')}
                        </Detail>
                        <Detail label={t('Employee code')}>
                            {leaveRequest.employee?.employeeCode ??
                                t('Not available')}
                        </Detail>
                        <Detail label={t('Department')}>
                            {leaveRequest.employee?.department ??
                                t('Not available')}
                        </Detail>
                        <Detail label={t('Gender')}>
                            {leaveRequest.employee?.gender ??
                                t('Not available')}
                        </Detail>
                        <Detail label={t('Start date')}>
                            {formatLeaveDate(
                                leaveRequest.startDate,
                                i18n.language,
                            )}
                        </Detail>
                        <Detail label={t('End date')}>
                            {formatLeaveDate(
                                leaveRequest.endDate,
                                i18n.language,
                            )}
                        </Detail>
                        <Detail label={t('Duration')}>
                            {t('{{count}} days', {
                                count: formatLeaveNumber(
                                    leaveRequest.durationDays,
                                    i18n.language,
                                ),
                            })}
                        </Detail>
                        <Detail label={t('Leave type')}>
                            {leaveRequest.leaveType?.label ??
                                t('Not available')}
                        </Detail>
                    </dl>
                </CardContent>
            </Card>

            <Card className="border-border/80 bg-sidebar shadow-xs">
                <CardHeader>
                    <CardTitle>{t('Workflow history')}</CardTitle>
                    <CardDescription>
                        {t(
                            'Review the configured approval steps for this Leave request.',
                        )}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {leaveRequest.workflowActions.length > 0 ? (
                        <ol className="divide-border/70 divide-y rounded-lg border">
                            {leaveRequest.workflowActions.map(
                                (workflowAction) => (
                                    <li
                                        key={workflowAction.id}
                                        className="flex flex-wrap items-start justify-between gap-4 p-4"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {workflowAction.stepOrder}.{' '}
                                                {workflowAction.stepName}
                                            </p>
                                            {workflowAction.actorName ? (
                                                <p className="text-muted-foreground mt-1 text-sm">
                                                    {t('Assigned to {{name}}', {
                                                        name: workflowAction.actorName,
                                                    })}
                                                </p>
                                            ) : null}
                                            {workflowAction.comment ? (
                                                <p className="text-muted-foreground mt-2 text-sm whitespace-pre-wrap">
                                                    {workflowAction.comment}
                                                </p>
                                            ) : null}
                                        </div>
                                        <StatusBadge
                                            tone={leaveRequestStatusTone(
                                                workflowAction.action,
                                            )}
                                        >
                                            {t(
                                                `Leave status ${workflowAction.action}`,
                                            )}
                                        </StatusBadge>
                                    </li>
                                ),
                            )}
                        </ol>
                    ) : (
                        <p className="text-muted-foreground rounded-lg border border-dashed p-6 text-center text-sm">
                            {t(
                                'No workflow actions are available for this Leave request.',
                            )}
                        </p>
                    )}
                </CardContent>
            </Card>

            {leaveRequest.canDecide ? (
                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Decision')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Decide the next eligible workflow step for this Leave request.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-3">
                        <Button
                            type="button"
                            onClick={() => openDecisionDialog('approved')}
                        >
                            <Check className="size-4" aria-hidden="true" />
                            {t('Approve')}
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={() => openDecisionDialog('rejected')}
                        >
                            <X className="size-4" aria-hidden="true" />
                            {t('Reject')}
                        </Button>
                    </CardContent>
                </Card>
            ) : null}

            <Card className="border-border/80 bg-sidebar shadow-xs">
                <CardHeader>
                    <CardTitle>{t('Reason or notes')}</CardTitle>
                </CardHeader>
                <CardContent>
                    <p className="text-sm whitespace-pre-wrap">
                        {leaveRequest.reason || t('Not available')}
                    </p>
                </CardContent>
            </Card>

            <Card className="border-border/80 bg-sidebar shadow-xs">
                <CardHeader>
                    <CardTitle>{t('Attachments')}</CardTitle>
                    <CardDescription>
                        {t(
                            'Download attachments that belong to this Leave request.',
                        )}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {leaveRequest.attachments.length > 0 ? (
                        <ul className="divide-border/70 divide-y rounded-lg border">
                            {leaveRequest.attachments.map((attachment) => (
                                <li
                                    key={attachment.id}
                                    className="flex flex-wrap items-center justify-between gap-3 p-3"
                                >
                                    <div className="flex min-w-0 items-center gap-3">
                                        <FileText
                                            className="text-muted-foreground size-4 shrink-0"
                                            aria-hidden="true"
                                        />
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-medium">
                                                {attachment.name}
                                            </p>
                                            <p className="text-muted-foreground mt-1 text-xs">
                                                {formatFileSize(
                                                    attachment.sizeBytes,
                                                )}
                                                {attachment.mimeType
                                                    ? ` · ${attachment.mimeType}`
                                                    : ''}
                                            </p>
                                        </div>
                                    </div>
                                    <Button asChild size="sm" variant="outline">
                                        <a href={attachment.downloadUrl}>
                                            <Download
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                            {t('Download')}
                                        </a>
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    ) : (
                        <p className="text-muted-foreground rounded-lg border border-dashed p-6 text-center text-sm">
                            {t(
                                'No attachments are available for this Leave request.',
                            )}
                        </p>
                    )}
                </CardContent>
            </Card>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent dir={i18n.dir()}>
                    <DialogHeader>
                        <DialogTitle>
                            {form.data.action === 'approved'
                                ? t('Approve Leave request')
                                : t('Reject Leave request')}
                        </DialogTitle>
                        <DialogDescription>
                            {t(
                                'This updates only the next eligible workflow step. A rejection ends the remaining approval process.',
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-2">
                        <Label htmlFor="hr-leave-decision-comment">
                            {t('Optional comment')}
                        </Label>
                        <textarea
                            id="hr-leave-decision-comment"
                            className="border-input focus-visible:border-ring focus-visible:ring-ring/50 min-h-24 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50"
                            value={form.data.comment}
                            onChange={(event) =>
                                form.setData('comment', event.target.value)
                            }
                            maxLength={5000}
                            aria-invalid={Boolean(form.errors.comment)}
                        />
                        {form.errors.comment ? (
                            <p className="text-destructive text-sm">
                                {form.errors.comment}
                            </p>
                        ) : null}
                    </div>
                    {form.errors.action ? (
                        <p className="text-destructive text-sm">
                            {form.errors.action}
                        </p>
                    ) : null}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setDialogOpen(false)}
                            disabled={form.processing}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button
                            type="button"
                            variant={
                                form.data.action === 'approved'
                                    ? 'default'
                                    : 'destructive'
                            }
                            onClick={submitDecision}
                            disabled={form.processing}
                        >
                            {form.data.action === 'approved'
                                ? t('Approve')
                                : t('Reject')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppPage>
    );
}

function Detail({ children, label }: { children: ReactNode; label: string }) {
    return (
        <div>
            <dt className="text-muted-foreground text-xs">{label}</dt>
            <dd className="mt-1 font-medium">{children}</dd>
        </div>
    );
}

function formatFileSize(sizeBytes: number): string {
    if (sizeBytes < 1024) {
        return `${sizeBytes} B`;
    }

    if (sizeBytes < 1024 * 1024) {
        return `${Math.round(sizeBytes / 1024)} KB`;
    }

    return `${(sizeBytes / (1024 * 1024)).toFixed(1)} MB`;
}
