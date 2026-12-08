import { Link, router, useForm } from '@inertiajs/react';
import {
    CalendarDays,
    Check,
    Eye,
    Filter,
    TriangleAlert,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { AppPage } from '@/components/app-page';
import {
    HRLeaveRequestFilterSheet,
    type HRLeaveFilterValues,
} from '@/components/hr/leave/hr-leave-request-filter-sheet';
import { HRLeaveRequestPagination } from '@/components/hr/leave/hr-leave-request-pagination';
import {
    formatLeaveDate,
    formatLeaveNumber,
    leaveRequestStatusTone,
} from '@/components/leave/leave-formatters';
import { StatusBadge } from '@/components/leave/status-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    bulkDecision as bulkLeaveDecisionRoute,
    index as leaveRequestsRoute,
    show as leaveRequestRoute,
} from '@/routes/hr/leaves';
import type { HRLeaveIndexPageProps } from '@/types';

const emptyFilters: HRLeaveFilterValues = {
    employeeId: '',
    departmentId: '',
    genderId: '',
    leaveTypeId: '',
    status: '',
    startDate: '',
    endDate: '',
};

export function HRLeaveRequestIndexPage({
    filterOptions,
    filters,
    leaveRequests,
}: HRLeaveIndexPageProps) {
    const { i18n, t } = useTranslation();
    const [filterSheetOpen, setFilterSheetOpen] = useState(false);
    const [bulkDialogOpen, setBulkDialogOpen] = useState(false);
    const [selectedLeaveIds, setSelectedLeaveIds] = useState<number[]>([]);
    const [values, setValues] = useState<HRLeaveFilterValues>(() =>
        toFilterValues(filters),
    );
    const bulkForm = useForm<{
        leave_ids: number[];
        action: 'approved' | 'rejected';
        comment: string;
    }>({
        leave_ids: [],
        action: 'approved',
        comment: '',
    });

    useEffect(() => {
        setValues(toFilterValues(filters));
    }, [filters]);

    useEffect(() => {
        const actionableIds = new Set(
            leaveRequests.data
                .filter((leaveRequest) => leaveRequest.canDecide)
                .map((leaveRequest) => leaveRequest.id),
        );

        setSelectedLeaveIds((current) =>
            current.filter((leaveId) => actionableIds.has(leaveId)),
        );
    }, [leaveRequests.data]);

    const applyFilters = () => {
        router.get(leaveRequestsRoute.url(), toQuery(values), {
            preserveScroll: true,
            replace: true,
        });
    };

    const clearFilters = () => {
        setValues(emptyFilters);
        router.get(
            leaveRequestsRoute.url(),
            {},
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const hasFilters = Object.values(values).some(Boolean);
    const actionableLeaveIds = leaveRequests.data
        .filter((leaveRequest) => leaveRequest.canDecide)
        .map((leaveRequest) => leaveRequest.id);
    const allActionableSelected =
        actionableLeaveIds.length > 0 &&
        actionableLeaveIds.every((leaveId) =>
            selectedLeaveIds.includes(leaveId),
        );

    const toggleSelection = (leaveId: number, selected: boolean) => {
        setSelectedLeaveIds((current) =>
            selected
                ? [...new Set([...current, leaveId])]
                : current.filter((id) => id !== leaveId),
        );
    };

    const toggleAllActionable = (selected: boolean) => {
        setSelectedLeaveIds(selected ? actionableLeaveIds : []);
    };

    const openBulkDialog = (action: 'approved' | 'rejected') => {
        bulkForm.setData({
            leave_ids: selectedLeaveIds,
            action,
            comment: '',
        });
        bulkForm.clearErrors();
        setBulkDialogOpen(true);
    };

    const submitBulkDecision = () => {
        bulkForm.patch(bulkLeaveDecisionRoute().url, {
            preserveScroll: true,
            onSuccess: () => {
                bulkForm.reset();
                setSelectedLeaveIds([]);
                setBulkDialogOpen(false);
            },
        });
    };

    return (
        <AppPage dir={i18n.dir()}>
            <header className="flex flex-wrap items-start justify-between gap-4">
                <div className="space-y-1">
                    <h1 className="text-foreground text-xl font-semibold tracking-tight">
                        {t('Leave Requests')}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        {t('Review Leave requests across the organization.')}
                    </p>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setFilterSheetOpen(true)}
                >
                    <Filter className="size-4" aria-hidden="true" />
                    {t('Filter leave requests')}
                </Button>
            </header>

            {selectedLeaveIds.length > 0 ? (
                <div className="border-border/80 bg-sidebar flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 shadow-xs">
                    <p className="text-sm font-medium">
                        {t('{{count}} Leave requests selected', {
                            count: selectedLeaveIds.length,
                        })}
                    </p>
                    <div className="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => openBulkDialog('approved')}
                        >
                            <Check className="size-4" aria-hidden="true" />
                            {t('Approve selected')}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="destructive"
                            onClick={() => openBulkDialog('rejected')}
                        >
                            <X className="size-4" aria-hidden="true" />
                            {t('Reject selected')}
                        </Button>
                    </div>
                </div>
            ) : null}

            <div
                role="note"
                className="border-warning/30 bg-warning/10 text-foreground flex items-start gap-3 rounded-lg border p-4"
            >
                <TriangleAlert
                    className="text-warning mt-0.5 size-4 shrink-0"
                    aria-hidden="true"
                />
                <p className="text-sm">
                    {t(
                        'Only requests with a server-confirmed eligible workflow step can be selected for a decision.',
                    )}
                </p>
            </div>

            <Card className="border-border/80 bg-sidebar shadow-xs">
                <CardHeader>
                    <CardTitle className="flex items-center gap-2">
                        <CalendarDays
                            className="text-muted-foreground size-4"
                            aria-hidden="true"
                        />
                        {t('Leave Requests')}
                    </CardTitle>
                    <CardDescription>
                        {t('{{count}} Leave requests found', {
                            count: leaveRequests.meta.total,
                        })}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {leaveRequests.data.length > 0 ? (
                        <>
                            <div className="hidden overflow-x-auto lg:block">
                                <table className="w-full min-w-225 text-sm">
                                    <thead className="border-border/70 text-muted-foreground border-b text-xs tracking-wide">
                                        <tr>
                                            <th className="w-12 px-3 py-3 text-start">
                                                <Checkbox
                                                    aria-label={t(
                                                        'Select all eligible Leave requests',
                                                    )}
                                                    checked={
                                                        allActionableSelected
                                                    }
                                                    disabled={
                                                        actionableLeaveIds.length ===
                                                        0
                                                    }
                                                    onCheckedChange={(
                                                        checked,
                                                    ) =>
                                                        toggleAllActionable(
                                                            checked === true,
                                                        )
                                                    }
                                                />
                                            </th>
                                            <th className="px-3 py-3 text-start font-medium">
                                                {t('Employee')}
                                            </th>
                                            <th className="px-3 py-3 text-start font-medium">
                                                {t('Department')}
                                            </th>
                                            <th className="px-3 py-3 text-start font-medium">
                                                {t('Leave type')}
                                            </th>
                                            <th className="px-3 py-3 text-start font-medium">
                                                {t('Leave dates')}
                                            </th>
                                            <th className="px-3 py-3 text-start font-medium">
                                                {t('Status')}
                                            </th>
                                            <th className="px-3 py-3 text-end font-medium">
                                                <span className="sr-only">
                                                    {t('View details')}
                                                </span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {leaveRequests.data.map(
                                            (leaveRequest) => (
                                                <tr
                                                    key={leaveRequest.id}
                                                    className="border-border/70 border-b last:border-0"
                                                >
                                                    <td className="px-3 py-4 align-top">
                                                        {leaveRequest.canDecide ? (
                                                            <Checkbox
                                                                aria-label={t(
                                                                    'Select Leave request for bulk decision',
                                                                )}
                                                                checked={selectedLeaveIds.includes(
                                                                    leaveRequest.id,
                                                                )}
                                                                onCheckedChange={(
                                                                    checked,
                                                                ) =>
                                                                    toggleSelection(
                                                                        leaveRequest.id,
                                                                        checked ===
                                                                            true,
                                                                    )
                                                                }
                                                            />
                                                        ) : null}
                                                    </td>
                                                    <td className="px-3 py-4 align-top">
                                                        <p className="font-medium">
                                                            {leaveRequest
                                                                .employee
                                                                ?.name ??
                                                                t(
                                                                    'Not available',
                                                                )}
                                                        </p>
                                                        {leaveRequest.employee ? (
                                                            <p className="text-muted-foreground mt-1 text-xs">
                                                                {
                                                                    leaveRequest
                                                                        .employee
                                                                        .employeeCode
                                                                }
                                                            </p>
                                                        ) : null}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-4 align-top">
                                                        {leaveRequest.employee
                                                            ?.department ??
                                                            t('Not available')}
                                                    </td>
                                                    <td className="px-3 py-4 align-top">
                                                        {leaveRequest.leaveType
                                                            ?.label ??
                                                            t('Not available')}
                                                    </td>
                                                    <td className="px-3 py-4 align-top">
                                                        <p>
                                                            {formatLeaveDate(
                                                                leaveRequest.startDate,
                                                                i18n.language,
                                                            )}{' '}
                                                            –{' '}
                                                            {formatLeaveDate(
                                                                leaveRequest.endDate,
                                                                i18n.language,
                                                            )}
                                                        </p>
                                                        <p className="text-muted-foreground mt-1 text-xs">
                                                            {t(
                                                                '{{count}} days',
                                                                {
                                                                    count: formatLeaveNumber(
                                                                        leaveRequest.durationDays,
                                                                        i18n.language,
                                                                    ),
                                                                },
                                                            )}
                                                        </p>
                                                    </td>
                                                    <td className="px-3 py-4 align-top">
                                                        <StatusBadge
                                                            tone={leaveRequestStatusTone(
                                                                leaveRequest.status,
                                                            )}
                                                        >
                                                            {t(
                                                                `Leave status ${leaveRequest.status}`,
                                                            )}
                                                        </StatusBadge>
                                                    </td>
                                                    <td className="px-3 py-4 text-end align-top">
                                                        <Button
                                                            asChild
                                                            size="sm"
                                                            variant="outline"
                                                        >
                                                            <Link
                                                                href={leaveRequestRoute(
                                                                    leaveRequest.id,
                                                                )}
                                                            >
                                                                <Eye
                                                                    className="size-4"
                                                                    aria-hidden="true"
                                                                />
                                                                {t(
                                                                    'View details',
                                                                )}
                                                            </Link>
                                                        </Button>
                                                    </td>
                                                </tr>
                                            ),
                                        )}
                                    </tbody>
                                </table>
                            </div>
                            <div className="space-y-3 lg:hidden">
                                {leaveRequests.data.map((leaveRequest) => (
                                    <article
                                        key={leaveRequest.id}
                                        className="border-border/70 space-y-3 rounded-lg border p-4"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 items-start gap-3">
                                                {leaveRequest.canDecide ? (
                                                    <Checkbox
                                                        aria-label={t(
                                                            'Select Leave request for bulk decision',
                                                        )}
                                                        checked={selectedLeaveIds.includes(
                                                            leaveRequest.id,
                                                        )}
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            toggleSelection(
                                                                leaveRequest.id,
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                    />
                                                ) : null}
                                                <div>
                                                    <p className="font-medium">
                                                        {leaveRequest.employee
                                                            ?.name ??
                                                            t('Not available')}
                                                    </p>
                                                    <p className="text-muted-foreground mt-1 text-xs">
                                                        {leaveRequest.employee
                                                            ?.employeeCode ??
                                                            t('Not available')}
                                                    </p>
                                                </div>
                                            </div>
                                            <StatusBadge
                                                tone={leaveRequestStatusTone(
                                                    leaveRequest.status,
                                                )}
                                            >
                                                {t(
                                                    `Leave status ${leaveRequest.status}`,
                                                )}
                                            </StatusBadge>
                                        </div>
                                        <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                            <div>
                                                <dt className="text-muted-foreground text-xs">
                                                    {t('Leave type')}
                                                </dt>
                                                <dd className="mt-1">
                                                    {leaveRequest.leaveType
                                                        ?.label ??
                                                        t('Not available')}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="text-muted-foreground text-xs">
                                                    {t('Leave dates')}
                                                </dt>
                                                <dd className="mt-1">
                                                    {formatLeaveDate(
                                                        leaveRequest.startDate,
                                                        i18n.language,
                                                    )}{' '}
                                                    –{' '}
                                                    {formatLeaveDate(
                                                        leaveRequest.endDate,
                                                        i18n.language,
                                                    )}
                                                </dd>
                                            </div>
                                        </dl>
                                        <Button
                                            asChild
                                            className="w-full"
                                            variant="outline"
                                        >
                                            <Link
                                                href={leaveRequestRoute(
                                                    leaveRequest.id,
                                                )}
                                            >
                                                {t('View details')}
                                            </Link>
                                        </Button>
                                    </article>
                                ))}
                            </div>
                            <div className="mt-6">
                                <HRLeaveRequestPagination
                                    links={leaveRequests.links}
                                    meta={leaveRequests.meta}
                                />
                            </div>
                        </>
                    ) : (
                        <div className="border-border/70 text-muted-foreground rounded-lg border border-dashed p-8 text-center">
                            <p className="text-foreground font-medium">
                                {t('No Leave requests found')}
                            </p>
                            <p className="mt-1 text-sm">
                                {hasFilters
                                    ? t(
                                          'Try changing or clearing the current filters.',
                                      )
                                    : t(
                                          'Leave requests will appear here when Employees submit them.',
                                      )}
                            </p>
                        </div>
                    )}
                </CardContent>
            </Card>

            <HRLeaveRequestFilterSheet
                filterOptions={filterOptions}
                open={filterSheetOpen}
                onOpenChange={setFilterSheetOpen}
                values={values}
                onValuesChange={(update) => setValues(update)}
                onApply={applyFilters}
                onClear={clearFilters}
            />

            <Dialog open={bulkDialogOpen} onOpenChange={setBulkDialogOpen}>
                <DialogContent dir={i18n.dir()}>
                    <DialogHeader>
                        <DialogTitle>
                            {bulkForm.data.action === 'approved'
                                ? t('Approve selected Leave requests')
                                : t('Reject selected Leave requests')}
                        </DialogTitle>
                        <DialogDescription>
                            {t(
                                'Each selected Leave request is rechecked and processed independently. Ineligible requests will be reported without preventing eligible requests from being decided.',
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-2">
                        <Label htmlFor="hr-leave-bulk-decision-comment">
                            {t('Optional comment')}
                        </Label>
                        <textarea
                            id="hr-leave-bulk-decision-comment"
                            className="border-input focus-visible:border-ring focus-visible:ring-ring/50 min-h-24 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50"
                            value={bulkForm.data.comment}
                            onChange={(event) =>
                                bulkForm.setData('comment', event.target.value)
                            }
                            maxLength={5000}
                            aria-invalid={Boolean(bulkForm.errors.comment)}
                        />
                        {bulkForm.errors.comment ? (
                            <p className="text-destructive text-sm">
                                {bulkForm.errors.comment}
                            </p>
                        ) : null}
                    </div>
                    {bulkForm.errors.leave_ids ? (
                        <p className="text-destructive text-sm">
                            {bulkForm.errors.leave_ids}
                        </p>
                    ) : null}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setBulkDialogOpen(false)}
                            disabled={bulkForm.processing}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button
                            type="button"
                            variant={
                                bulkForm.data.action === 'approved'
                                    ? 'default'
                                    : 'destructive'
                            }
                            onClick={submitBulkDecision}
                            disabled={bulkForm.processing}
                        >
                            {bulkForm.data.action === 'approved'
                                ? t('Approve selected')
                                : t('Reject selected')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppPage>
    );
}

function toFilterValues(
    filters: HRLeaveIndexPageProps['filters'],
): HRLeaveFilterValues {
    return {
        employeeId: filters.employeeId ? String(filters.employeeId) : '',
        departmentId: filters.departmentId ? String(filters.departmentId) : '',
        genderId: filters.genderId ? String(filters.genderId) : '',
        leaveTypeId: filters.leaveTypeId ? String(filters.leaveTypeId) : '',
        status: filters.status ?? '',
        startDate: filters.startDate ?? '',
        endDate: filters.endDate ?? '',
    };
}

function toQuery(values: HRLeaveFilterValues): Record<string, string> {
    const query: Record<string, string> = {};

    if (values.employeeId) query.employee_id = values.employeeId;
    if (values.departmentId) query.department_id = values.departmentId;
    if (values.genderId) query.gender_id = values.genderId;
    if (values.leaveTypeId) query.leave_type_id = values.leaveTypeId;
    if (values.status) query.status = values.status;
    if (values.startDate) query.start_date = values.startDate;
    if (values.endDate) query.end_date = values.endDate;

    return query;
}
