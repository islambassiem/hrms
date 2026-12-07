import { Link } from '@inertiajs/react';
import { Copy, Mail, Pencil, UserRound, UsersRound } from 'lucide-react';
import type { ReactNode } from 'react';
import { useTranslation } from 'react-i18next';
import { toast } from 'sonner';

import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { edit as editEmployeeRoute } from '@/routes/hr/employees';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type {
    HREmployeeDirectoryEmployee,
    HREmployeeDirectoryPaginationLinks,
    HREmployeeDirectoryPaginationMeta,
} from '@/types';

type HREmployeeDirectoryListProps = {
    employees: HREmployeeDirectoryEmployee[];
    hasAppliedFilters: boolean;
    links: HREmployeeDirectoryPaginationLinks;
    meta: HREmployeeDirectoryPaginationMeta;
};

export function HREmployeeDirectoryList({
    employees,
    hasAppliedFilters,
    links,
    meta,
}: HREmployeeDirectoryListProps) {
    const { t } = useTranslation();

    return (
        <Card className="border-border/80 bg-sidebar shadow-xs">
            <CardHeader>
                <CardTitle>{t('Employees')}</CardTitle>
                <CardDescription>
                    {t('Employees found', { count: meta.total })}
                </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                {employees.length > 0 ? (
                    <>
                        <div className="hidden overflow-hidden rounded-lg border lg:block">
                            <table className="w-full table-fixed text-start text-sm">
                                <caption className="sr-only">
                                    {t('Employee directory list')}
                                </caption>
                                <thead className="bg-muted/40 text-muted-foreground border-b">
                                    <tr>
                                        <TableHeading className="w-[20%]">
                                            {t('Employee')}
                                        </TableHeading>
                                        <TableHeading className="w-[10%]">
                                            {t('Employee code')}
                                        </TableHeading>
                                        <TableHeading className="w-[13%]">
                                            {t('Iqama number')}
                                        </TableHeading>
                                        <TableHeading className="w-[10%]">
                                            {t('Gender')}
                                        </TableHeading>
                                        <TableHeading className="w-[16%]">
                                            {t('Department')}
                                        </TableHeading>
                                        <TableHeading className="w-[23%]">
                                            {t('Official email')}
                                        </TableHeading>
                                        <TableHeading className="w-[8%]">
                                            <span className="sr-only">
                                                {t('Edit employee')}
                                            </span>
                                        </TableHeading>
                                    </tr>
                                </thead>
                                <tbody className="divide-border divide-y">
                                    {employees.map((employee) => (
                                        <EmployeeTableRow
                                            key={employee.id}
                                            employee={employee}
                                        />
                                    ))}
                                </tbody>
                            </table>
                        </div>

                        <ul className="grid gap-3 lg:hidden">
                            {employees.map((employee) => (
                                <EmployeeCard
                                    key={employee.id}
                                    employee={employee}
                                />
                            ))}
                        </ul>
                    </>
                ) : (
                    <EmptyEmployeeList hasAppliedFilters={hasAppliedFilters} />
                )}
                <DirectoryPagination links={links} meta={meta} />
            </CardContent>
        </Card>
    );
}
function EmployeeTableRow({
    employee,
}: {
    employee: HREmployeeDirectoryEmployee;
}) {
    const { t } = useTranslation();

    return (
        <tr className="align-top">
            <td className="px-4 py-4">
                <EmployeeIdentity employee={employee} />
            </td>
            <td
                className="text-foreground px-4 py-4 font-mono text-xs"
                dir="ltr"
            >
                {employee.employeeCode}
            </td>
            <td className="px-4 py-4">
                <IqamaNumber employee={employee} />
            </td>
            <td className="text-foreground px-4 py-4">
                {employee.gender?.name ?? t('Not available')}
            </td>
            <td className="text-foreground px-4 py-4">
                {employee.department?.name ?? t('Not available')}
            </td>
            <td className="px-4 py-4">
                <EmployeeEmail employee={employee} />
            </td>
            <td className="px-4 py-4 text-end">
                <EditEmployeeButton employee={employee} compact />
            </td>
        </tr>
    );
}

function EmployeeCard({ employee }: { employee: HREmployeeDirectoryEmployee }) {
    const { t } = useTranslation();

    return (
        <li className="bg-card min-w-0 rounded-lg border p-4 shadow-xs">
            <EmployeeIdentity employee={employee} />
            <dl className="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-2">
                <Detail label={t('Employee code')}>
                    <span dir="ltr" className="font-mono text-xs">
                        {employee.employeeCode}
                    </span>
                </Detail>
                <Detail label={t('Iqama number')}>
                    <IqamaNumber employee={employee} />
                </Detail>
                <Detail label={t('Job status')}>
                    <StatusBadge isActive={employee.isActive} />
                </Detail>
                <Detail label={t('Gender')}>
                    {employee.gender?.name ?? t('Not available')}
                </Detail>
                <Detail label={t('Department')}>
                    {employee.department?.name ?? t('Not available')}
                </Detail>
                <Detail label={t('Official email')}>
                    <EmployeeEmail employee={employee} />
                </Detail>
            </dl>
            <div className="mt-4 border-t pt-4">
                <EditEmployeeButton employee={employee} />
            </div>
        </li>
    );
}

function EditEmployeeButton({
    employee,
    compact = false,
}: {
    employee: HREmployeeDirectoryEmployee;
    compact?: boolean;
}) {
    const { t } = useTranslation();

    return (
        <Button
            asChild
            variant="outline"
            size={compact ? 'icon' : 'sm'}
            className="shrink-0"
        >
            <Link
                href={editEmployeeRoute(employee.id).url}
                aria-label={compact ? t('Edit employee') : undefined}
                title={compact ? t('Edit employee') : undefined}
            >
                <Pencil className="size-3.5" aria-hidden="true" />
                {compact ? (
                    <span className="sr-only">{t('Edit employee')}</span>
                ) : (
                    t('Edit employee')
                )}
            </Link>
        </Button>
    );
}

function EmployeeIdentity({
    employee,
}: {
    employee: HREmployeeDirectoryEmployee;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex min-w-0 items-center gap-3">
            <Avatar className="size-10 rounded-lg">
                <AvatarImage
                    src={employee.image ?? undefined}
                    alt={employee.name}
                />
                <AvatarFallback className="bg-muted text-muted-foreground rounded-lg">
                    <UserRound className="size-5" aria-hidden="true" />
                </AvatarFallback>
            </Avatar>
            <div className="min-w-0 space-y-1">
                <div className="flex min-w-0 items-center gap-1">
                    <span className="text-foreground min-w-0 font-medium break-words">
                        {employee.name}
                    </span>
                    <CopyButton
                        value={employee.name}
                        label={t('Copy employee name')}
                    />
                </div>
                <StatusBadge isActive={employee.isActive} />
            </div>
        </div>
    );
}

function IqamaNumber({ employee }: { employee: HREmployeeDirectoryEmployee }) {
    const { t } = useTranslation();

    if (!employee.iqamaNumber) {
        return (
            <span className="text-muted-foreground">{t('Not available')}</span>
        );
    }

    return (
        <div className="flex items-center gap-1" dir="ltr">
            <span className="text-foreground font-mono text-xs">
                {employee.iqamaNumber}
            </span>
            <CopyButton
                value={employee.iqamaNumber}
                label={t('Copy Iqama number')}
            />
        </div>
    );
}

function EmployeeEmail({
    employee,
}: {
    employee: HREmployeeDirectoryEmployee;
}) {
    const { t } = useTranslation();

    if (!employee.officialEmail) {
        return (
            <span className="text-muted-foreground">{t('Not available')}</span>
        );
    }

    return (
        <a
            href={`mailto:${employee.officialEmail}`}
            dir="ltr"
            className="text-foreground hover:text-primary inline-flex max-w-full items-start gap-2 break-all underline-offset-4 hover:underline focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2"
        >
            <Mail
                className="text-muted-foreground mt-0.5 size-4 shrink-0"
                aria-hidden="true"
            />
            <span>{employee.officialEmail}</span>
        </a>
    );
}

function StatusBadge({ isActive }: { isActive: boolean }) {
    const { t } = useTranslation();

    return (
        <Badge variant={isActive ? 'secondary' : 'outline'}>
            {isActive ? t('Active') : t('Inactive')}
        </Badge>
    );
}

function CopyButton({ label, value }: { label: string; value: string }) {
    const { t } = useTranslation();

    const copy = async () => {
        try {
            if (!navigator.clipboard) {
                throw new Error('Clipboard API is unavailable.');
            }

            await navigator.clipboard.writeText(value);
            toast.success(t('Copied to clipboard'));
        } catch {
            toast.error(t('Could not copy to clipboard'));
        }
    };

    return (
        <Button
            type="button"
            variant="ghost"
            size="icon"
            className="size-7 shrink-0"
            onClick={() => void copy()}
            aria-label={label}
        >
            <Copy className="size-3.5" aria-hidden="true" />
        </Button>
    );
}

function EmptyEmployeeList({
    hasAppliedFilters,
}: {
    hasAppliedFilters: boolean;
}) {
    const { t } = useTranslation();

    return (
        <div className="flex flex-col items-center gap-3 rounded-lg border py-10 text-center">
            <span className="bg-muted text-muted-foreground flex size-11 items-center justify-center rounded-lg">
                <UsersRound className="size-5" aria-hidden="true" />
            </span>
            <div className="space-y-1">
                <p className="text-foreground font-medium">
                    {hasAppliedFilters
                        ? t('No employees match these filters.')
                        : t('No employees found.')}
                </p>
                <p className="text-muted-foreground text-sm">
                    {hasAppliedFilters
                        ? t('Try changing or clearing your search filters.')
                        : t(
                              'Employees will appear here when records are available.',
                          )}
                </p>
            </div>
        </div>
    );
}

function DirectoryPagination({
    links,
    meta,
}: {
    links: HREmployeeDirectoryPaginationLinks;
    meta: HREmployeeDirectoryPaginationMeta;
}) {
    const { t } = useTranslation();

    if (meta.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={t('Employee directory pagination')}
            className="flex flex-wrap items-center justify-between gap-3"
        >
            {links.prev ? (
                <Button asChild variant="outline">
                    <Link href={links.prev} preserveScroll>
                        {t('Previous')}
                    </Link>
                </Button>
            ) : (
                <Button variant="outline" disabled>
                    {t('Previous')}
                </Button>
            )}
            <p className="text-muted-foreground text-sm">
                {t('Page {{current}} of {{total}}', {
                    current: meta.current_page,
                    total: meta.last_page,
                })}
            </p>
            {links.next ? (
                <Button asChild variant="outline">
                    <Link href={links.next} preserveScroll>
                        {t('Next')}
                    </Link>
                </Button>
            ) : (
                <Button variant="outline" disabled>
                    {t('Next')}
                </Button>
            )}
        </nav>
    );
}

function TableHeading({
    children,
    className,
}: {
    children: ReactNode;
    className: string;
}) {
    return (
        <th
            scope="col"
            className={`px-4 py-3 text-start font-medium ${className}`}
        >
            {children}
        </th>
    );
}

function Detail({ children, label }: { children: ReactNode; label: string }) {
    return (
        <div className="min-w-0 space-y-1">
            <dt className="text-muted-foreground text-xs">{label}</dt>
            <dd className="text-foreground min-w-0 text-sm font-medium break-words">
                {children}
            </dd>
        </div>
    );
}
