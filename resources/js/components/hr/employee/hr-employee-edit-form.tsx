import { Link, useForm } from '@inertiajs/react';
import type { FormDataKeys, FormDataValues } from '@inertiajs/core';
import {
    Award,
    CircleAlert,
    IdCard,
    MapPin,
    Pencil,
    Save,
    ShieldCheck,
} from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { AppPage } from '@/components/app-page';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    index as employeesIndexRoute,
    update as updateEmployeeRoute,
} from '@/routes/hr/employees';
import { edit as editAddressRoute } from '@/routes/hr/employees/address';
import { index as identitiesIndexRoute } from '@/routes/hr/employees/identities';
import { index as qualificationsIndexRoute } from '@/routes/hr/employees/qualifications';
import type {
    HREmployeeEditEmployee,
    HREmployeeEditFormData,
    HREmployeeEditFormOptions,
    HREmployeeEditOption,
} from '@/types';

const emptyOption = '__none__';

type HREmployeeEditFormProps = {
    employee: HREmployeeEditEmployee;
    formOptions: HREmployeeEditFormOptions;
};

export function HREmployeeEditForm({
    employee,
    formOptions,
}: HREmployeeEditFormProps) {
    const { i18n, t } = useTranslation();
    const form = useForm<HREmployeeEditFormData>(toFormData(employee));
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setIsConfirmOpen(true);
    };

    const submit = () => {
        setIsConfirmOpen(false);
        form.patch(updateEmployeeRoute(employee.id).url, {
            preserveScroll: true,
            preserveState: 'errors',
        });
    };

    const setField = <Key extends FormDataKeys<HREmployeeEditFormData>>(
        field: Key,
        value: FormDataValues<HREmployeeEditFormData, Key>,
    ) => {
        form.setData(field, value);
        form.clearErrors(field);
    };

    const setOption = (
        field:
            | 'head_id'
            | 'gender_id'
            | 'nationality_id'
            | 'category_id'
            | 'department_id'
            | 'organization_id'
            | 'job_title_id'
            | 'leave_policy_id'
            | 'academic_rank_id'
            | 'administrative_rank_id',
        value: string,
    ) => {
        const allowsEmpty =
            field === 'head_id' ||
            field === 'organization_id' ||
            field === 'job_title_id' ||
            field === 'leave_policy_id' ||
            field === 'academic_rank_id' ||
            field === 'administrative_rank_id';
        const selectedValue =
            allowsEmpty && value === emptyOption ? null : Number(value);

        if (field === 'organization_id') {
            setField('organization_id', selectedValue);
            setField(
                'organization_start_date',
                selectedValue === employee.sponsorship?.organizationId
                    ? employee.sponsorship.startDate
                    : null,
            );

            return;
        }

        if (field === 'job_title_id') {
            setField('job_title_id', selectedValue);
            setField(
                'job_title_effective_date',
                selectedValue === employee.jobTitle?.id
                    ? employee.jobTitle.startDate
                    : null,
            );

            return;
        }

        if (field === 'leave_policy_id') {
            setField('leave_policy_id', selectedValue);
            setField(
                'leave_policy_effective_date',
                selectedValue === employee.leavePolicy?.id
                    ? employee.leavePolicy.startDate
                    : null,
            );

            return;
        }

        setField(field, selectedValue);
    };

    const setRankType = (value: string) => {
        const rankType =
            value === emptyOption
                ? null
                : (value as HREmployeeEditFormData['rank_type']);

        setField('rank_type', rankType);
        setField('academic_rank_id', null);
        setField('administrative_rank_id', null);
        setField('rank_effective_date', null);
    };

    return (
        <AppPage dir={i18n.dir()}>
            <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div className="space-y-1">
                    <h1 className="text-foreground text-xl font-semibold tracking-tight">
                        {t('Edit employee')}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        {t(
                            'Update the employee profile and current organization assignment.',
                        )}
                    </p>
                </div>
                <Button asChild variant="outline" className="w-full sm:w-auto">
                    <Link href={employeesIndexRoute()}>
                        {t('Back to employees')}
                    </Link>
                </Button>
            </header>

            <form onSubmit={handleSubmit} className="space-y-6">
                {form.hasErrors ? (
                    <Alert variant="destructive">
                        <CircleAlert aria-hidden="true" />
                        <AlertTitle>{t('Check the form')}</AlertTitle>
                        <AlertDescription>
                            {Object.values(form.errors)[0]}
                        </AlertDescription>
                    </Alert>
                ) : null}

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Employee profile')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Update the employee’s personal and contact information.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        <TextField
                            id="employee-code"
                            label={t('Employee code')}
                            value={form.data.employee_code}
                            error={form.errors.employee_code}
                            onChange={(value) =>
                                setField('employee_code', value)
                            }
                            required
                            direction="ltr"
                        />
                        <TextField
                            id="official-email"
                            label={t('Official email')}
                            type="email"
                            value={form.data.official_email}
                            error={form.errors.official_email}
                            onChange={(value) =>
                                setField('official_email', value)
                            }
                            required
                            direction="ltr"
                        />
                        <TextField
                            id="personal-email"
                            label={t('Personal email')}
                            type="email"
                            value={form.data.email}
                            error={form.errors.email}
                            onChange={(value) => setField('email', value)}
                            required
                            direction="ltr"
                        />
                        <TextField
                            id="first-name-en"
                            label={t('First name (English)')}
                            value={form.data.first_name_en}
                            error={form.errors.first_name_en}
                            onChange={(value) =>
                                setField('first_name_en', value)
                            }
                            required
                            direction="ltr"
                        />
                        <TextField
                            id="last-name-en"
                            label={t('Last name (English)')}
                            value={form.data.last_name_en}
                            error={form.errors.last_name_en}
                            onChange={(value) =>
                                setField('last_name_en', value)
                            }
                            required
                            direction="ltr"
                        />
                        <TextField
                            id="first-name-ar"
                            label={t('First name (Arabic)')}
                            value={form.data.first_name_ar}
                            error={form.errors.first_name_ar}
                            onChange={(value) =>
                                setField('first_name_ar', value)
                            }
                            required
                            direction="rtl"
                        />
                        <TextField
                            id="last-name-ar"
                            label={t('Last name (Arabic)')}
                            value={form.data.last_name_ar}
                            error={form.errors.last_name_ar}
                            onChange={(value) =>
                                setField('last_name_ar', value)
                            }
                            required
                            direction="rtl"
                        />
                        <TextField
                            id="middle-name-en"
                            label={t('Middle name (English)')}
                            value={form.data.middle_name_en ?? ''}
                            error={form.errors.middle_name_en}
                            onChange={(value) =>
                                setField('middle_name_en', value || null)
                            }
                            direction="ltr"
                        />
                        <TextField
                            id="middle-name-ar"
                            label={t('Middle name (Arabic)')}
                            value={form.data.middle_name_ar ?? ''}
                            error={form.errors.middle_name_ar}
                            onChange={(value) =>
                                setField('middle_name_ar', value || null)
                            }
                            direction="rtl"
                        />
                        <TextField
                            id="third-name-en"
                            label={t('Third name (English)')}
                            value={form.data.third_name_en ?? ''}
                            error={form.errors.third_name_en}
                            onChange={(value) =>
                                setField('third_name_en', value || null)
                            }
                            direction="ltr"
                        />
                        <TextField
                            id="third-name-ar"
                            label={t('Third name (Arabic)')}
                            value={form.data.third_name_ar ?? ''}
                            error={form.errors.third_name_ar}
                            onChange={(value) =>
                                setField('third_name_ar', value || null)
                            }
                            direction="rtl"
                        />
                        <TextField
                            id="employee-phone"
                            label={t('Phone number')}
                            type="tel"
                            value={form.data.phone ?? ''}
                            error={form.errors.phone}
                            onChange={(value) =>
                                setField('phone', value || null)
                            }
                            direction="ltr"
                        />
                        <TextField
                            id="date-of-birth"
                            label={t('Date of birth')}
                            type="date"
                            value={form.data.date_of_birth}
                            error={form.errors.date_of_birth}
                            onChange={(value) =>
                                setField('date_of_birth', value)
                            }
                            required
                            direction={i18n.dir()}
                        />
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Current assignments')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Changing an assignment closes the current record one day before the selected effective date.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        <LookupSelect
                            id="employee-job-title"
                            label={t('Current job title')}
                            options={formOptions.jobTitles}
                            value={form.data.job_title_id}
                            error={form.errors.job_title_id}
                            direction={i18n.dir()}
                            emptyLabel={t('Not selected')}
                            onValueChange={(value) =>
                                setOption('job_title_id', value)
                            }
                        />
                        <TextField
                            id="job-title-effective-date"
                            label={t('Job title effective date')}
                            type="date"
                            value={form.data.job_title_effective_date ?? ''}
                            error={form.errors.job_title_effective_date}
                            onChange={(value) =>
                                setField(
                                    'job_title_effective_date',
                                    value || null,
                                )
                            }
                            direction={i18n.dir()}
                        />
                        <LookupSelect
                            id="employee-leave-policy"
                            label={t('Current leave policy')}
                            options={formOptions.leavePolicies}
                            value={form.data.leave_policy_id}
                            error={form.errors.leave_policy_id}
                            direction={i18n.dir()}
                            emptyLabel={t('Not selected')}
                            onValueChange={(value) =>
                                setOption('leave_policy_id', value)
                            }
                        />
                        <TextField
                            id="leave-policy-effective-date"
                            label={t('Leave policy effective date')}
                            type="date"
                            value={form.data.leave_policy_effective_date ?? ''}
                            error={form.errors.leave_policy_effective_date}
                            onChange={(value) =>
                                setField(
                                    'leave_policy_effective_date',
                                    value || null,
                                )
                            }
                            direction={i18n.dir()}
                        />
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Employee ranks')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Changing a Rank closes the current record one day before the selected effective date.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-5">
                        <div className="grid gap-4 md:grid-cols-2">
                            <RankSummary
                                label={t('Current academic rank')}
                                name={employee.academicRank?.name}
                                startDate={employee.academicRank?.startDate}
                            />
                            <RankSummary
                                label={t('Current administrative rank')}
                                name={employee.administrativeRank?.name}
                                startDate={
                                    employee.administrativeRank?.startDate
                                }
                            />
                        </div>

                        <div className="grid gap-5 md:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="employee-rank-type">
                                    {t('Rank type')}
                                </Label>
                                <Select
                                    value={form.data.rank_type ?? emptyOption}
                                    onValueChange={setRankType}
                                >
                                    <SelectTrigger
                                        id="employee-rank-type"
                                        dir={i18n.dir()}
                                        aria-invalid={Boolean(
                                            form.errors.rank_type,
                                        )}
                                    >
                                        <SelectValue
                                            placeholder={t('Select rank type')}
                                        />
                                    </SelectTrigger>
                                    <SelectContent
                                        dir={i18n.dir()}
                                        align="start"
                                    >
                                        <SelectItem value={emptyOption}>
                                            {t('Select rank type')}
                                        </SelectItem>
                                        <SelectItem value="academic">
                                            {t('Academic rank')}
                                        </SelectItem>
                                        <SelectItem value="administrative">
                                            {t('Administrative rank')}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <InputError message={form.errors.rank_type} />
                            </div>

                            {form.data.rank_type === 'academic' ? (
                                <LookupSelect
                                    id="employee-academic-rank"
                                    label={t('Academic rank')}
                                    options={formOptions.academicRanks}
                                    value={form.data.academic_rank_id}
                                    error={form.errors.academic_rank_id}
                                    direction={i18n.dir()}
                                    emptyLabel={t('Select an option')}
                                    onValueChange={(value) =>
                                        setOption('academic_rank_id', value)
                                    }
                                />
                            ) : null}

                            {form.data.rank_type === 'administrative' ? (
                                <LookupSelect
                                    id="employee-administrative-rank"
                                    label={t('Administrative rank')}
                                    options={formOptions.administrativeRanks}
                                    value={form.data.administrative_rank_id}
                                    error={form.errors.administrative_rank_id}
                                    direction={i18n.dir()}
                                    emptyLabel={t('Select an option')}
                                    onValueChange={(value) =>
                                        setOption(
                                            'administrative_rank_id',
                                            value,
                                        )
                                    }
                                />
                            ) : null}

                            {form.data.rank_type !== null ? (
                                <TextField
                                    id="rank-effective-date"
                                    label={t('Rank effective date')}
                                    type="date"
                                    value={form.data.rank_effective_date ?? ''}
                                    error={form.errors.rank_effective_date}
                                    onChange={(value) =>
                                        setField(
                                            'rank_effective_date',
                                            value || null,
                                        )
                                    }
                                    direction={i18n.dir()}
                                    required
                                />
                            ) : null}
                        </div>
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Work assignment')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Update the direct Department and reporting assignment.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        <LookupSelect
                            id="employee-department"
                            label={t('Department')}
                            options={formOptions.departments}
                            value={form.data.department_id}
                            error={form.errors.department_id}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setOption('department_id', value)
                            }
                        />
                        <LookupSelect
                            id="employee-manager"
                            label={t('Direct supervisor')}
                            options={formOptions.managers}
                            value={form.data.head_id}
                            error={form.errors.head_id}
                            direction={i18n.dir()}
                            emptyLabel={t('Not selected')}
                            onValueChange={(value) =>
                                setOption('head_id', value)
                            }
                        />
                        <LookupSelect
                            id="employee-gender"
                            label={t('Gender')}
                            options={formOptions.genders}
                            value={form.data.gender_id}
                            error={form.errors.gender_id}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setOption('gender_id', value)
                            }
                        />
                        <LookupSelect
                            id="employee-category"
                            label={t('Category')}
                            options={formOptions.categories}
                            value={form.data.category_id}
                            error={form.errors.category_id}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setOption('category_id', value)
                            }
                        />
                        <LookupSelect
                            id="employee-nationality"
                            label={t('Nationality')}
                            options={formOptions.nationalities}
                            value={form.data.nationality_id}
                            error={form.errors.nationality_id}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setOption('nationality_id', value)
                            }
                        />
                        <TextField
                            id="joining-date"
                            label={t('Joining date')}
                            type="date"
                            value={form.data.joining_date}
                            error={form.errors.joining_date}
                            onChange={(value) =>
                                setField('joining_date', value)
                            }
                            required
                            direction={i18n.dir()}
                        />
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Organization transfer')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Changing the organization closes the current sponsorship one day before the new effective date.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        <LookupSelect
                            id="employee-organization"
                            label={t('Current organization')}
                            options={formOptions.organizations}
                            value={form.data.organization_id}
                            error={form.errors.organization_id}
                            required
                            direction={i18n.dir()}
                            emptyLabel={
                                employee.sponsorship
                                    ? undefined
                                    : t('Not selected')
                            }
                            onValueChange={(value) =>
                                setOption('organization_id', value)
                            }
                        />
                        <TextField
                            id="organization-start-date"
                            label={t('Organization effective date')}
                            type="date"
                            value={form.data.organization_start_date ?? ''}
                            error={form.errors.organization_start_date}
                            onChange={(value) =>
                                setField(
                                    'organization_start_date',
                                    value || null,
                                )
                            }
                            direction={i18n.dir()}
                        />
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Employment status')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Record a leaving date when applicable. Active status is updated by the scheduled system process.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-5">
                        <Alert>
                            <ShieldCheck aria-hidden="true" />
                            <AlertTitle>
                                {form.data.leaving_date
                                    ? t('Leaving date recorded')
                                    : t('Active status is system-managed')}
                            </AlertTitle>
                            <AlertDescription>
                                {t(
                                    'HR cannot manually change the active status from this page.',
                                )}
                            </AlertDescription>
                        </Alert>
                        <div className="max-w-sm">
                            <TextField
                                id="leaving-date"
                                label={t('Leaving date')}
                                type="date"
                                value={form.data.leaving_date ?? ''}
                                error={form.errors.leaving_date}
                                onChange={(value) =>
                                    setField('leaving_date', value || null)
                                }
                                direction={i18n.dir()}
                            />
                        </div>
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Additional details')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Update optional employee contact and identification details.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        <TextField
                            id="home-phone"
                            label={t('Home telephone number')}
                            type="tel"
                            value={form.data.home_telephone_number ?? ''}
                            error={form.errors.home_telephone_number}
                            onChange={(value) =>
                                setField('home_telephone_number', value || null)
                            }
                            direction="ltr"
                        />
                        <TextField
                            id="home-country-identity"
                            label={t('Home country identity')}
                            value={form.data.home_country_identity ?? ''}
                            error={form.errors.home_country_identity}
                            onChange={(value) =>
                                setField('home_country_identity', value || null)
                            }
                            direction="ltr"
                        />
                        <TextField
                            id="blood-type"
                            label={t('Blood type')}
                            value={form.data.blood_type ?? ''}
                            error={form.errors.blood_type}
                            onChange={(value) =>
                                setField('blood_type', value || null)
                            }
                        />
                        <div className="grid gap-4 sm:grid-cols-3 md:col-span-2">
                            <ManagementLink
                                description={t(
                                    'Manage this employee’s qualification records.',
                                )}
                                href={qualificationsIndexRoute(employee.id).url}
                                icon={
                                    <Award
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                }
                                label={t('Manage qualifications')}
                            />
                            <ManagementLink
                                description={t(
                                    'Manage the employee’s optional address record.',
                                )}
                                href={editAddressRoute(employee.id).url}
                                icon={
                                    <MapPin
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                }
                                label={t('Manage address')}
                            />
                            <ManagementLink
                                description={t(
                                    'Manage the employee’s Iqama and Passport records.',
                                )}
                                href={identitiesIndexRoute(employee.id).url}
                                icon={
                                    <IdCard
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                }
                                label={t('Manage identities')}
                            />
                        </div>
                    </CardContent>
                </Card>

                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Button
                        asChild
                        variant="outline"
                        className="w-full sm:w-auto"
                    >
                        <Link href={employeesIndexRoute()}>{t('Cancel')}</Link>
                    </Button>
                    <Button
                        type="submit"
                        className="w-full sm:w-auto"
                        disabled={form.processing}
                    >
                        {form.processing ? (
                            t('Saving changes')
                        ) : (
                            <>
                                <Save className="size-4" aria-hidden="true" />
                                {t('Save changes')}
                            </>
                        )}
                    </Button>
                </div>
            </form>

            <Dialog open={isConfirmOpen} onOpenChange={setIsConfirmOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {t('Confirm employee update')}
                        </DialogTitle>
                        <DialogDescription>
                            {form.data.rank_type === null
                                ? t(
                                      'Review the employee profile and assignment changes before saving.',
                                  )
                                : t(
                                      'The current rank record will close one day before the selected effective date.',
                                  )}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setIsConfirmOpen(false)}
                        >
                            {t('Continue editing')}
                        </Button>
                        <Button type="button" onClick={submit}>
                            <Pencil className="size-4" aria-hidden="true" />
                            {t('Save changes')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppPage>
    );
}

function ManagementLink({
    description,
    href,
    icon,
    label,
}: {
    description: string;
    href: string;
    icon: ReactNode;
    label: string;
}) {
    return (
        <div>
            <Button asChild variant="outline" className="w-full">
                <Link href={href}>
                    {icon}
                    {label}
                </Link>
            </Button>
            <p className="text-muted-foreground mt-2 text-sm">{description}</p>
        </div>
    );
}

function RankSummary({
    label,
    name,
    startDate,
}: {
    label: string;
    name: string | null | undefined;
    startDate: string | null | undefined;
}) {
    const { t } = useTranslation();

    return (
        <div className="border-border/70 bg-background rounded-lg border p-4">
            <p className="text-muted-foreground text-sm">{label}</p>
            <p className="text-foreground mt-1 font-medium">
                {name ?? t('Not assigned')}
            </p>
            <p className="text-muted-foreground mt-1 text-sm">
                {startDate
                    ? t('Effective date: {{date}}', { date: startDate })
                    : t('No effective date recorded')}
            </p>
        </div>
    );
}

function TextField({
    direction,
    error,
    id,
    label,
    onChange,
    required = false,
    type = 'text',
    value,
}: {
    direction?: 'ltr' | 'rtl';
    error?: string;
    id: string;
    label: string;
    onChange: (value: string) => void;
    required?: boolean;
    type?: 'date' | 'email' | 'tel' | 'text';
    value: string;
}) {
    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type={type}
                dir={direction}
                lang={direction}
                value={value}
                required={required}
                aria-invalid={Boolean(error)}
                onChange={(event) => onChange(event.target.value)}
            />
            <InputError message={error} />
        </div>
    );
}

function LookupSelect({
    direction,
    emptyLabel,
    error,
    id,
    label,
    onValueChange,
    options,
    required = false,
    value,
}: {
    direction: 'ltr' | 'rtl';
    emptyLabel?: string;
    error?: string;
    id: string;
    label: string;
    onValueChange: (value: string) => void;
    options: HREmployeeEditOption[];
    required?: boolean;
    value: number | null;
}) {
    const { t } = useTranslation();
    const selectValue = value === null ? emptyOption : String(value);

    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            <Select value={selectValue} onValueChange={onValueChange}>
                <SelectTrigger
                    id={id}
                    dir={direction}
                    aria-invalid={Boolean(error)}
                    aria-required={required}
                >
                    <SelectValue placeholder={t('Select an option')} />
                </SelectTrigger>
                <SelectContent dir={direction} align="start">
                    {emptyLabel ? (
                        <SelectItem value={emptyOption}>
                            {emptyLabel}
                        </SelectItem>
                    ) : null}
                    {options.map((option) => (
                        <SelectItem key={option.id} value={String(option.id)}>
                            {option.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </div>
    );
}

function toFormData(employee: HREmployeeEditEmployee): HREmployeeEditFormData {
    const { profile, sponsorship } = employee;

    return {
        head_id: profile.headId,
        employee_code: profile.employeeCode,
        first_name_ar: profile.firstNameAr,
        middle_name_ar: profile.middleNameAr,
        third_name_ar: profile.thirdNameAr,
        last_name_ar: profile.lastNameAr,
        first_name_en: profile.firstNameEn,
        middle_name_en: profile.middleNameEn,
        third_name_en: profile.thirdNameEn,
        last_name_en: profile.lastNameEn,
        gender_id: profile.genderId,
        nationality_id: profile.nationalityId,
        category_id: profile.categoryId,
        department_id: profile.departmentId,
        email: profile.personalEmail,
        official_email: profile.officialEmail ?? '',
        phone: profile.phone,
        date_of_birth: profile.dateOfBirth ?? '',
        joining_date: profile.joiningDate ?? '',
        leaving_date: profile.leavingDate,
        home_telephone_number: profile.homeTelephoneNumber,
        home_country_identity: profile.homeCountryIdentity,
        blood_type: profile.bloodType,
        organization_id: sponsorship?.organizationId ?? null,
        organization_start_date: sponsorship?.startDate ?? null,
        job_title_id: employee.jobTitle?.id ?? null,
        job_title_effective_date: employee.jobTitle?.startDate ?? null,
        leave_policy_id: employee.leavePolicy?.id ?? null,
        leave_policy_effective_date: employee.leavePolicy?.startDate ?? null,
        rank_type: null,
        academic_rank_id: null,
        administrative_rank_id: null,
        rank_effective_date: null,
    };
}
