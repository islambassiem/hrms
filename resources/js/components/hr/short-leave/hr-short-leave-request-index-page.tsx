import { Link, router, useForm } from '@inertiajs/react';
import { CalendarClock, Check, Eye, Filter, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { AppPage } from '@/components/app-page';
import {
    HRShortLeaveRequestFilterSheet,
    type HRShortLeaveFilterValues,
} from '@/components/hr/short-leave/hr-short-leave-request-filter-sheet';
import { HRShortLeaveRequestPagination } from '@/components/hr/short-leave/hr-short-leave-request-pagination';
import {
    formatLeaveDate,
    formatLeaveTime,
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
    bulkDecision as bulkShortLeaveDecisionRoute,
    index as shortLeaveRequestsRoute,
    show as shortLeaveRequestRoute,
} from '@/routes/hr/short-leaves';
import type { HRShortLeaveIndexPageProps } from '@/types';

const emptyFilters: HRShortLeaveFilterValues = {
    employeeId: '',
    departmentId: '',
    genderId: '',
    shortLeaveTypeId: '',
    status: '',
    startDate: '',
    endDate: '',
};

export function HRShortLeaveRequestIndexPage({
    filterOptions,
    filters,
    shortLeaveRequests,
}: HRShortLeaveIndexPageProps) {
    const { i18n, t } = useTranslation();
    const [filterSheetOpen, setFilterSheetOpen] = useState(false);
    const [bulkDialogOpen, setBulkDialogOpen] = useState(false);
    const [selectedShortLeaveIds, setSelectedShortLeaveIds] = useState<
        number[]
    >([]);
    const [values, setValues] = useState<HRShortLeaveFilterValues>(() =>
        toFilterValues(filters),
    );
    const bulkForm = useForm<{
        short_leave_ids: number[];
        action: 'approved' | 'rejected';
        comment: string;
    }>({
        short_leave_ids: [],
        action: 'approved',
        comment: '',
    });

    useEffect(() => {
        setValues(toFilterValues(filters));
    }, [filters]);

    useEffect(() => {
        const actionableIds = new Set(
            shortLeaveRequests.data
                .filter((shortLeaveRequest) => shortLeaveRequest.canDecide)
                .map((shortLeaveRequest) => shortLeaveRequest.id),
        );

        setSelectedShortLeaveIds((current) =>
            current.filter((shortLeaveId) => actionableIds.has(shortLeaveId)),
        );
    }, [shortLeaveRequests.data]);

    const applyFilters = () => {
        router.get(shortLeaveRequestsRoute.url(), toQuery(values), {
            preserveScroll: true,
            replace: true,
        });
    };

    const clearFilters = () => {
        setValues(emptyFilters);
        router.get(
            shortLeaveRequestsRoute.url(),
            {},
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const actionableShortLeaveIds = shortLeaveRequests.data
        .filter((shortLeaveRequest) => shortLeaveRequest.canDecide)
        .map((shortLeaveRequest) => shortLeaveRequest.id);
    const allActionableSelected =
        actionableShortLeaveIds.length > 0 &&
        actionableShortLeaveIds.every((shortLeaveId) =>
            selectedShortLeaveIds.includes(shortLeaveId),
        );
    const hasFilters = Object.values(values).some(Boolean);

    const toggleSelection = (shortLeaveId: number, selected: boolean) => {
        setSelectedShortLeaveIds((current) =>
            selected
                ? [...new Set([...current, shortLeaveId])]
                : current.filter((id) => id !== shortLeaveId),
        );
    };

    const toggleAllActionable = (selected: boolean) => {
        setSelectedShortLeaveIds(selected ? actionableShortLeaveIds : []);
    };

    const openBulkDialog = (action: 'approved' | 'rejected') => {
        bulkForm.setData({
            short_leave_ids: selectedShortLeaveIds,
            action,
            comment: '',
        });
        bulkForm.clearErrors();
        setBulkDialogOpen(true);
    };

    const submitBulkDecision = () => {
        bulkForm.patch(bulkShortLeaveDecisionRoute().url, {
            preserveScroll: true,
            onSuccess: () => {
                bulkForm.reset();
                setSelectedShortLeaveIds([]);
                setBulkDialogOpen(false);
            },
        });
    };

    return (
        <AppPage dir={i18n.dir()}>
            <header className="flex flex-wrap items-start justify-between gap-4">
                <div className="space-y-1">
                    <h1 className="text-foreground text-xl font-semibold tracking-tight">
                        {t('Short Leave Requests')}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        {t(
                            'Review Short Leave requests across the organization.',
                        )}
                    </p>
                </div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={() => setFilterSheetOpen(true)}
                >
                    <Filter className="size-4" aria-hidden="true" />
                    {t('Filter Short Leave requests')}
                </Button>
            </header>

            {selectedShortLeaveIds.length > 0 ? (
                <div className="border-border/80 bg-sidebar flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 shadow-xs">
                    <p className="text-sm font-medium">
                        {t('{{count}} Short Leave requests selected', {
                            count: selectedShortLeaveIds.length,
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

            <Card className="border-border/80 bg-sidebar shadow-xs">
                <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-4">
                    <div>
                        <CardTitle>{t('Short Leave Requests')}</CardTitle>
                        <CardDescription className="mt-1">
                            {t('{{count}} requests found', {
                                count: shortLeaveRequests.meta.total,
                            })}
                        </CardDescription>
                    </div>
                </CardHeader>
                <CardContent>
                    {shortLeaveRequests.data.length > 0 ? (
                        <>
                            <div className="hidden overflow-x-auto lg:block">
                                <table className="w-full min-w-225 text-sm">
                                    <thead className="border-border/70 border-b text-start text-xs uppercase">
                                        <tr>
                                            <th className="w-12 px-3 py-3 text-start">
                                                {actionableShortLeaveIds.length >
                                                0 ? (
                                                    <Checkbox
                                                        aria-label={t(
                                                            'Select all actionable Short Leave requests',
                                                        )}
                                                        checked={
                                                            allActionableSelected
                                                        }
                                                        onCheckedChange={(
                                                            checked,
                                                        ) =>
                                                            toggleAllActionable(
                                                                checked ===
                                                                    true,
                                                            )
                                                        }
                                                    />
                                                ) : null}
                                            </th>
                                            <th className="px-3 py-3 text-start">
                                                {t('Employee')}
                                            </th>
                                            <th className="px-3 py-3 text-start">
                                                {t('Department')}
                                            </th>
                                            <th className="px-3 py-3 text-start">
                                                {t('Short Leave type')}
                                            </th>
                                            <th className="px-3 py-3 text-start">
                                                {t('Date and time')}
                                            </th>
                                            <th className="px-3 py-3 text-start">
                                                {t('Status')}
                                            </th>
                                            <th className="px-3 py-3 text-end">
                                                <span className="sr-only">
                                                    {t('Actions')}
                                                </span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-border/70 divide-y">
                                        {shortLeaveRequests.data.map(
                                            (shortLeaveRequest) => (
                                                <tr key={shortLeaveRequest.id}>
                                                    <td className="px-3 py-4 align-top">
                                                        {shortLeaveRequest.canDecide ? (
                                                            <Checkbox
                                                                aria-label={t(
                                                                    'Select Short Leave request for bulk decision',
                                                                )}
                                                                checked={selectedShortLeaveIds.includes(
                                                                    shortLeaveRequest.id,
                                                                )}
                                                                onCheckedChange={(
                                                                    checked,
                                                                ) =>
                                                                    toggleSelection(
                                                                        shortLeaveRequest.id,
                                                                        checked ===
                                                                            true,
                                                                    )
                                                                }
                                                            />
                                                        ) : null}
                                                    </td>
                                                    <td className="px-3 py-4 align-top">
                                                        <p className="font-medium">
                                                            {shortLeaveRequest
                                                                .employee
                                                                ?.name ??
                                                                t(
                                                                    'Not available',
                                                                )}
                                                        </p>
                                                        {shortLeaveRequest.employee ? (
                                                            <p className="text-muted-foreground mt-1 text-xs">
                                                                {
                                                                    shortLeaveRequest
                                                                        .employee
                                                                        .employeeCode
                                                                }
                                                            </p>
                                                        ) : null}
                                                    </td>
                                                    <td className="text-muted-foreground px-3 py-4 align-top">
                                                        {shortLeaveRequest
                                                            .employee
                                                            ?.department ??
                                                            t('Not available')}
                                                    </td>
                                                    <td className="px-3 py-4 align-top">
                                                        {shortLeaveRequest
                                                            .shortLeaveType
                                                            ?.name ??
                                                            t('Not available')}
                                                    </td>
                                                    <td className="px-3 py-4 align-top">
                                                        <p>
                                                            {formatLeaveDate(
                                                                shortLeaveRequest.shortLeaveDate,
                                                                i18n.language,
                                                            )}
                                                        </p>
                                                        <p className="text-muted-foreground mt-1 text-xs">
                                                            {formatLeaveTime(
                                                                shortLeaveRequest.shortLeaveFrom,
                                                                i18n.language,
                                                            )}{' '}
                                                            –{' '}
                                                            {formatLeaveTime(
                                                                shortLeaveRequest.shortLeaveTo,
                                                                i18n.language,
                                                            )}
                                                        </p>
                                                    </td>
                                                    <td className="px-3 py-4 align-top">
                                                        <StatusBadge
                                                            tone={leaveRequestStatusTone(
                                                                shortLeaveRequest.status,
                                                            )}
                                                        >
                                                            {t(
                                                                `Short Leave status ${shortLeaveRequest.status}`,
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
                                                                href={shortLeaveRequestRoute(
                                                                    shortLeaveRequest.id,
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
                                {shortLeaveRequests.data.map(
                                    (shortLeaveRequest) => (
                                        <article
                                            key={shortLeaveRequest.id}
                                            className="border-border/70 space-y-3 rounded-lg border p-4"
                                        >
                                            <div className="flex items-start justify-between gap-3">
                                                <div className="flex min-w-0 items-start gap-3">
                                                    {shortLeaveRequest.canDecide ? (
                                                        <Checkbox
                                                            aria-label={t(
                                                                'Select Short Leave request for bulk decision',
                                                            )}
                                                            checked={selectedShortLeaveIds.includes(
                                                                shortLeaveRequest.id,
                                                            )}
                                                            onCheckedChange={(
                                                                checked,
                                                            ) =>
                                                                toggleSelection(
                                                                    shortLeaveRequest.id,
                                                                    checked ===
                                                                        true,
                                                                )
                                                            }
                                                        />
                                                    ) : null}
                                                    <div className="min-w-0">
                                                        <p className="truncate font-medium">
                                                            {shortLeaveRequest
                                                                .employee
                                                                ?.name ??
                                                                t(
                                                                    'Not available',
                                                                )}
                                                        </p>
                                                        <p className="text-muted-foreground mt-1 text-xs">
                                                            {shortLeaveRequest
                                                                .employee
                                                                ?.employeeCode ??
                                                                t(
                                                                    'Not available',
                                                                )}
                                                        </p>
                                                    </div>
                                                </div>
                                                <StatusBadge
                                                    tone={leaveRequestStatusTone(
                                                        shortLeaveRequest.status,
                                                    )}
                                                >
                                                    {t(
                                                        `Short Leave status ${shortLeaveRequest.status}`,
                                                    )}
                                                </StatusBadge>
                                            </div>
                                            <dl className="grid gap-3 text-sm sm:grid-cols-2">
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">
                                                        {t('Short Leave type')}
                                                    </dt>
                                                    <dd className="mt-1">
                                                        {shortLeaveRequest
                                                            .shortLeaveType
                                                            ?.name ??
                                                            t('Not available')}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="text-muted-foreground text-xs">
                                                        {t('Date and time')}
                                                    </dt>
                                                    <dd className="mt-1">
                                                        {formatLeaveDate(
                                                            shortLeaveRequest.shortLeaveDate,
                                                            i18n.language,
                                                        )}
                                                        <span className="text-muted-foreground ms-2">
                                                            {formatLeaveTime(
                                                                shortLeaveRequest.shortLeaveFrom,
                                                                i18n.language,
                                                            )}{' '}
                                                            –{' '}
                                                            {formatLeaveTime(
                                                                shortLeaveRequest.shortLeaveTo,
                                                                i18n.language,
                                                            )}
                                                        </span>
                                                    </dd>
                                                </div>
                                            </dl>
                                            <Button
                                                asChild
                                                className="w-full"
                                                variant="outline"
                                            >
                                                <Link
                                                    href={shortLeaveRequestRoute(
                                                        shortLeaveRequest.id,
                                                    )}
                                                >
                                                    {t('View details')}
                                                </Link>
                                            </Button>
                                        </article>
                                    ),
                                )}
                            </div>

                            <div className="mt-6">
                                <HRShortLeaveRequestPagination
                                    links={shortLeaveRequests.links}
                                    meta={shortLeaveRequests.meta}
                                />
                            </div>
                        </>
                    ) : (
                        <div className="border-border/70 text-muted-foreground rounded-lg border border-dashed p-8 text-center">
                            <CalendarClock
                                className="text-muted-foreground mx-auto size-6"
                                aria-hidden="true"
                            />
                            <p className="text-foreground mt-3 font-medium">
                                {t('No Short Leave requests found')}
                            </p>
                            <p className="mt-1 text-sm">
                                {hasFilters
                                    ? t(
                                          'Try changing or clearing the current filters.',
                                      )
                                    : t(
                                          'Short Leave requests will appear here when Employees submit them.',
                                      )}
                            </p>
                        </div>
                    )}
                </CardContent>
            </Card>

            <HRShortLeaveRequestFilterSheet
                filterOptions={filterOptions}
                open={filterSheetOpen}
                values={values}
                onOpenChange={setFilterSheetOpen}
                onValuesChange={(update) => setValues(update)}
                onApply={applyFilters}
                onClear={clearFilters}
            />

            <Dialog open={bulkDialogOpen} onOpenChange={setBulkDialogOpen}>
                <DialogContent dir={i18n.dir()}>
                    <DialogHeader>
                        <DialogTitle>
                            {bulkForm.data.action === 'approved'
                                ? t('Approve selected Short Leave requests')
                                : t('Reject selected Short Leave requests')}
                        </DialogTitle>
                        <DialogDescription>
                            {t(
                                'Each selected Short Leave request is rechecked and processed independently. Ineligible requests will be reported without preventing eligible requests from being decided.',
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-2">
                        <Label htmlFor="hr-short-leave-bulk-decision-comment">
                            {t('Optional comment')}
                        </Label>
                        <textarea
                            id="hr-short-leave-bulk-decision-comment"
                            className="border-input focus-visible:border-ring focus-visible:ring-ring/50 min-h-24 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50"
                            value={bulkForm.data.comment}
                            maxLength={5000}
                            aria-invalid={Boolean(bulkForm.errors.comment)}
                            onChange={(event) =>
                                bulkForm.setData('comment', event.target.value)
                            }
                        />
                        {bulkForm.errors.comment ? (
                            <p className="text-destructive text-sm">
                                {bulkForm.errors.comment}
                            </p>
                        ) : null}
                    </div>
                    {bulkForm.errors.short_leave_ids ? (
                        <p className="text-destructive text-sm">
                            {bulkForm.errors.short_leave_ids}
                        </p>
                    ) : null}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            disabled={bulkForm.processing}
                            onClick={() => setBulkDialogOpen(false)}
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
                            disabled={bulkForm.processing}
                            onClick={submitBulkDecision}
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
    filters: HRShortLeaveIndexPageProps['filters'],
): HRShortLeaveFilterValues {
    return {
        employeeId: filters.employeeId ? String(filters.employeeId) : '',
        departmentId: filters.departmentId ? String(filters.departmentId) : '',
        genderId: filters.genderId ? String(filters.genderId) : '',
        shortLeaveTypeId: filters.shortLeaveTypeId
            ? String(filters.shortLeaveTypeId)
            : '',
        status: filters.status ?? '',
        startDate: filters.startDate ?? '',
        endDate: filters.endDate ?? '',
    };
}

function toQuery(values: HRShortLeaveFilterValues): Record<string, string> {
    const query: Record<string, string> = {};

    if (values.employeeId) query.employee_id = values.employeeId;
    if (values.departmentId) query.department_id = values.departmentId;
    if (values.genderId) query.gender_id = values.genderId;
    if (values.shortLeaveTypeId) {
        query.short_leave_type_id = values.shortLeaveTypeId;
    }
    if (values.status) query.status = values.status;
    if (values.startDate) query.start_date = values.startDate;
    if (values.endDate) query.end_date = values.endDate;

    return query;
}
