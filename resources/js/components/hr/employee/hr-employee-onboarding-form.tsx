import { router, useForm } from '@inertiajs/react';
import { CircleAlert, Plus, Save, Trash2 } from 'lucide-react';
import type { ComponentProps, FormEvent } from 'react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardFooter,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import { dashboard } from '@/routes/hr';
import { store } from '@/routes/hr/employees';
import type {
    HREmployeeOnboardingAddressFormData,
    HREmployeeOnboardingFormData,
    HREmployeeOnboardingFormOptions,
    HREmployeeOnboardingIdentityFormData,
    HREmployeeOnboardingOption,
    HREmployeeOnboardingProfileFormData,
    HREmployeeOnboardingQualificationFormData,
    HREmployeeOnboardingRankFormData,
    HREmployeeOnboardingRankTypeOption,
} from '@/types';

const emptySelectionValue = '__none__';

type HREmployeeOnboardingFormProps = {
    options: HREmployeeOnboardingFormOptions;
};

export function HREmployeeOnboardingForm({
    options,
}: HREmployeeOnboardingFormProps) {
    const { t, i18n } = useTranslation();
    const form = useForm<HREmployeeOnboardingFormData>(emptyFormData(options));
    const [includeAddress, setIncludeAddress] = useState(false);
    const [includePassport, setIncludePassport] = useState(false);
    const [includeRank, setIncludeRank] = useState(false);
    const [isConfirmationOpen, setIsConfirmationOpen] = useState(false);
    const [isDiscardConfirmationOpen, setIsDiscardConfirmationOpen] =
        useState(false);
    const isIqama = form.data.identity.type === options.iqamaIdentityTypeId;

    const setEmployeeValue = (
        field: keyof HREmployeeOnboardingProfileFormData,
        value: string | number | null,
    ) => {
        form.setData('employee', {
            ...form.data.employee,
            [field]: value,
        });
        form.clearErrors(`employee.${field}`);
    };

    const setIdentityValue = (
        identity: 'identity' | 'passport',
        field: keyof HREmployeeOnboardingIdentityFormData,
        value: string | number | null,
    ) => {
        form.setData(identity, {
            ...form.data[identity],
            [field]: value,
        });
        form.clearErrors(`${identity}.${field}`);
    };

    const setAddressValue = (
        field: keyof HREmployeeOnboardingAddressFormData,
        value: string,
    ) => {
        form.setData('address', {
            ...form.data.address,
            [field]: value,
        });
        form.clearErrors(`address.${field}`);
    };

    const setRankValue = (
        field: keyof HREmployeeOnboardingRankFormData,
        value: 'academic' | 'administrative' | number | null,
    ) => {
        const rank = {
            ...form.data.rank,
            [field]: value,
        };

        if (field === 'type') {
            rank.academic_rank_id = null;
            rank.administrative_rank_id = null;
        }

        form.setData('rank', rank);
        form.clearErrors(`rank.${field}`);
    };

    const setQualificationValue = (
        index: number,
        field: keyof HREmployeeOnboardingQualificationFormData,
        value: boolean | number | string | null,
    ) => {
        form.setData(
            'qualifications',
            form.data.qualifications.map((qualification, qualificationIndex) =>
                qualificationIndex === index
                    ? { ...qualification, [field]: value }
                    : qualification,
            ),
        );
        form.clearErrors(`qualifications.${index}.${field}`);
    };

    const handleSubmit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setIsConfirmationOpen(true);
    };

    const submit = () => {
        setIsConfirmationOpen(false);

        form.transform((data) => ({
            ...data,
            address: includeAddress ? data.address : null,
            passport: includePassport ? data.passport : null,
            rank: includeRank ? data.rank : null,
        }));
        form.post(store().url, {
            preserveScroll: true,
            preserveState: 'errors',
            onSuccess: () => {
                form.reset();
                form.clearErrors();
                setIncludeAddress(false);
                setIncludePassport(false);
                setIncludeRank(false);
            },
        });
    };

    const cancel = () => {
        if (form.isDirty) {
            setIsDiscardConfirmationOpen(true);

            return;
        }

        router.visit(dashboard().url);
    };

    const discardChanges = () => {
        setIsDiscardConfirmationOpen(false);
        router.visit(dashboard().url);
    };

    return (
        <div
            dir={i18n.dir()}
            className="mx-auto flex w-full max-w-360 flex-col gap-6 p-4 sm:p-6"
        >
            <header className="space-y-1">
                <h1 className="text-foreground text-xl font-semibold tracking-tight">
                    {t('Add employee')}
                </h1>
                <p className="text-muted-foreground text-sm">
                    {t(
                        'Create the employee profile and its required employment records.',
                    )}
                </p>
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
                                'Record the employee identity and contact details.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        <TextField
                            id="employee-code"
                            label={t('Employee code')}
                            value={form.data.employee.employee_code}
                            error={form.errors['employee.employee_code']}
                            required
                            onChange={(value) =>
                                setEmployeeValue('employee_code', value)
                            }
                        />
                        <TextField
                            id="employee-email"
                            label={t('Official email')}
                            type="email"
                            value={form.data.employee.email}
                            error={form.errors['employee.email']}
                            required
                            onChange={(value) =>
                                setEmployeeValue('email', value)
                            }
                        />
                        <TextField
                            id="employee-first-name-en"
                            label={t('First name (English)')}
                            value={form.data.employee.first_name_en}
                            error={form.errors['employee.first_name_en']}
                            required
                            minLength={2}
                            onChange={(value) =>
                                setEmployeeValue('first_name_en', value)
                            }
                        />
                        <TextField
                            id="employee-last-name-en"
                            label={t('Last name (English)')}
                            value={form.data.employee.last_name_en}
                            error={form.errors['employee.last_name_en']}
                            required
                            minLength={2}
                            onChange={(value) =>
                                setEmployeeValue('last_name_en', value)
                            }
                        />
                        <TextField
                            id="employee-first-name-ar"
                            label={t('First name (Arabic)')}
                            value={form.data.employee.first_name_ar}
                            error={form.errors['employee.first_name_ar']}
                            required
                            direction="rtl"
                            minLength={2}
                            onChange={(value) =>
                                setEmployeeValue('first_name_ar', value)
                            }
                        />
                        <TextField
                            id="employee-last-name-ar"
                            label={t('Last name (Arabic)')}
                            value={form.data.employee.last_name_ar}
                            error={form.errors['employee.last_name_ar']}
                            required
                            direction="rtl"
                            minLength={2}
                            onChange={(value) =>
                                setEmployeeValue('last_name_ar', value)
                            }
                        />
                        <TextField
                            id="employee-middle-name-en"
                            label={t('Middle name (English)')}
                            value={form.data.employee.middle_name_en}
                            error={form.errors['employee.middle_name_en']}
                            onChange={(value) =>
                                setEmployeeValue('middle_name_en', value)
                            }
                        />
                        <TextField
                            id="employee-middle-name-ar"
                            label={t('Middle name (Arabic)')}
                            value={form.data.employee.middle_name_ar}
                            error={form.errors['employee.middle_name_ar']}
                            direction="rtl"
                            onChange={(value) =>
                                setEmployeeValue('middle_name_ar', value)
                            }
                        />
                        <TextField
                            id="employee-third-name-en"
                            label={t('Third name (English)')}
                            value={form.data.employee.third_name_en}
                            error={form.errors['employee.third_name_en']}
                            onChange={(value) =>
                                setEmployeeValue('third_name_en', value)
                            }
                        />
                        <TextField
                            id="employee-third-name-ar"
                            label={t('Third name (Arabic)')}
                            value={form.data.employee.third_name_ar}
                            error={form.errors['employee.third_name_ar']}
                            direction="rtl"
                            onChange={(value) =>
                                setEmployeeValue('third_name_ar', value)
                            }
                        />
                        <LookupSelect
                            id="employee-gender"
                            label={t('Gender')}
                            options={options.genders}
                            value={form.data.employee.gender_id}
                            error={form.errors['employee.gender_id']}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setEmployeeValue('gender_id', value)
                            }
                        />
                        <LookupSelect
                            id="employee-nationality"
                            label={t('Nationality')}
                            options={options.nationalities}
                            value={form.data.employee.nationality_id}
                            error={form.errors['employee.nationality_id']}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setEmployeeValue('nationality_id', value)
                            }
                        />
                        <TextField
                            id="employee-date-of-birth"
                            label={t('Date of birth')}
                            type="date"
                            value={form.data.employee.date_of_birth}
                            error={form.errors['employee.date_of_birth']}
                            required
                            direction={i18n.dir()}
                            language={i18n.language}
                            onChange={(value) =>
                                setEmployeeValue('date_of_birth', value)
                            }
                        />
                        <TextField
                            id="employee-phone"
                            label={t('Phone number')}
                            type="tel"
                            value={form.data.employee.phone}
                            error={form.errors['employee.phone']}
                            onChange={(value) =>
                                setEmployeeValue('phone', value)
                            }
                        />
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Employment assignment')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Set the current department, organization, position, and Leave Policy.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        <LookupSelect
                            id="employee-category"
                            label={t('Category')}
                            options={options.categories}
                            value={form.data.employee.category_id}
                            error={form.errors['employee.category_id']}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setEmployeeValue('category_id', value)
                            }
                        />
                        <LookupSelect
                            id="employee-department"
                            label={t('Department')}
                            options={options.departments}
                            value={form.data.employee.department_id}
                            error={form.errors['employee.department_id']}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setEmployeeValue('department_id', value)
                            }
                        />
                        <LookupSelect
                            id="employee-manager"
                            label={t('Direct manager')}
                            options={options.managers.map((manager) => ({
                                id: manager.id,
                                name: `${manager.name} (${manager.employeeCode})`,
                            }))}
                            value={form.data.employee.head_id}
                            error={form.errors['employee.head_id']}
                            direction={i18n.dir()}
                            onValueChange={(value) =>
                                setEmployeeValue('head_id', value)
                            }
                        />
                        <TextField
                            id="employee-joining-date"
                            label={t('Joining date')}
                            type="date"
                            value={form.data.employee.joining_date}
                            error={form.errors['employee.joining_date']}
                            required
                            direction={i18n.dir()}
                            language={i18n.language}
                            onChange={(value) =>
                                setEmployeeValue('joining_date', value)
                            }
                        />
                        <LookupSelect
                            id="employee-job-title"
                            label={t('Job title')}
                            options={options.jobTitles}
                            value={form.data.job_title_id}
                            error={form.errors.job_title_id}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) => {
                                form.setData('job_title_id', value);
                                form.clearErrors('job_title_id');
                            }}
                        />
                        <LookupSelect
                            id="employee-organization"
                            label={t('Organization')}
                            options={options.organizations}
                            value={form.data.organization_id}
                            error={form.errors.organization_id}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) => {
                                form.setData('organization_id', value);
                                form.clearErrors('organization_id');
                            }}
                        />
                        <LookupSelect
                            id="employee-leave-policy"
                            label={t('Leave Policy')}
                            options={options.leavePolicies}
                            value={form.data.leave_policy_id}
                            error={form.errors.leave_policy_id}
                            required
                            direction={i18n.dir()}
                            onValueChange={(value) => {
                                form.setData('leave_policy_id', value);
                                form.clearErrors('leave_policy_id');
                            }}
                        />
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Identification')}</CardTitle>
                        <CardDescription>
                            {t(
                                'An Iqama or National Identity is required. A Passport is optional.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-6">
                        <div className="grid gap-5 md:grid-cols-2">
                            <LookupSelect
                                id="primary-identity-type"
                                label={t('Identity type')}
                                options={options.primaryIdentityTypes}
                                value={form.data.identity.type}
                                error={form.errors['identity.type']}
                                required
                                direction={i18n.dir()}
                                onValueChange={(value) =>
                                    setIdentityValue('identity', 'type', value)
                                }
                            />
                            <TextField
                                id="primary-identity-number"
                                label={t('Identity number')}
                                value={form.data.identity.identity_number}
                                error={form.errors['identity.identity_number']}
                                required
                                inputMode={isIqama ? 'numeric' : undefined}
                                minLength={isIqama ? 10 : undefined}
                                maxLength={isIqama ? 10 : 15}
                                pattern={isIqama ? '[0-9]{10}' : undefined}
                                onChange={(value) =>
                                    setIdentityValue(
                                        'identity',
                                        'identity_number',
                                        value,
                                    )
                                }
                            />
                            <TextField
                                id="primary-identity-place-of-issue"
                                label={t('Place of issue')}
                                value={form.data.identity.place_of_issue}
                                error={form.errors['identity.place_of_issue']}
                                onChange={(value) =>
                                    setIdentityValue(
                                        'identity',
                                        'place_of_issue',
                                        value,
                                    )
                                }
                            />
                            <TextField
                                id="primary-identity-issue-date"
                                label={t('Issue date')}
                                type="date"
                                value={form.data.identity.issue_date}
                                error={form.errors['identity.issue_date']}
                                direction={i18n.dir()}
                                language={i18n.language}
                                onChange={(value) =>
                                    setIdentityValue(
                                        'identity',
                                        'issue_date',
                                        value,
                                    )
                                }
                            />
                            <TextField
                                id="primary-identity-expiry-date"
                                label={t('Expiry date')}
                                type="date"
                                value={form.data.identity.expiry_date}
                                error={form.errors['identity.expiry_date']}
                                required
                                direction={i18n.dir()}
                                language={i18n.language}
                                min={
                                    isIqama
                                        ? options.iqamaEarliestExpiryDate
                                        : undefined
                                }
                                onChange={(value) =>
                                    setIdentityValue(
                                        'identity',
                                        'expiry_date',
                                        value,
                                    )
                                }
                            />
                            {isIqama ? (
                                <p className="text-muted-foreground text-sm">
                                    {t(
                                        'Iqama numbers must contain exactly 10 digits.',
                                    )}
                                </p>
                            ) : null}
                        </div>

                        <OptionalSectionToggle
                            id="include-passport"
                            checked={includePassport}
                            label={t('Add Passport details')}
                            onCheckedChange={setIncludePassport}
                        />

                        {includePassport ? (
                            <div className="border-border/70 grid gap-5 border-t pt-6 md:grid-cols-2">
                                <TextField
                                    id="passport-type"
                                    label={t('Passport type')}
                                    value={options.passportIdentityType.name}
                                    disabled
                                />
                                <TextField
                                    id="passport-number"
                                    label={t('Passport number')}
                                    value={form.data.passport.identity_number}
                                    error={
                                        form.errors['passport.identity_number']
                                    }
                                    required
                                    onChange={(value) =>
                                        setIdentityValue(
                                            'passport',
                                            'identity_number',
                                            value,
                                        )
                                    }
                                />
                                <TextField
                                    id="passport-place-of-issue"
                                    label={t('Place of issue')}
                                    value={form.data.passport.place_of_issue}
                                    error={
                                        form.errors['passport.place_of_issue']
                                    }
                                    onChange={(value) =>
                                        setIdentityValue(
                                            'passport',
                                            'place_of_issue',
                                            value,
                                        )
                                    }
                                />
                                <TextField
                                    id="passport-issue-date"
                                    label={t('Issue date')}
                                    type="date"
                                    value={form.data.passport.issue_date}
                                    error={form.errors['passport.issue_date']}
                                    direction={i18n.dir()}
                                    language={i18n.language}
                                    onChange={(value) =>
                                        setIdentityValue(
                                            'passport',
                                            'issue_date',
                                            value,
                                        )
                                    }
                                />
                                <TextField
                                    id="passport-expiry-date"
                                    label={t('Expiry date')}
                                    type="date"
                                    value={form.data.passport.expiry_date}
                                    error={form.errors['passport.expiry_date']}
                                    required
                                    direction={i18n.dir()}
                                    language={i18n.language}
                                    onChange={(value) =>
                                        setIdentityValue(
                                            'passport',
                                            'expiry_date',
                                            value,
                                        )
                                    }
                                />
                            </div>
                        ) : null}
                    </CardContent>
                </Card>

                <Card className="border-border/80 bg-sidebar shadow-xs">
                    <CardHeader>
                        <CardTitle>{t('Optional details')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Add personal, address, rank, and qualification information when it is available.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-8">
                        <div className="grid gap-5 md:grid-cols-2">
                            <LookupSelect
                                id="employee-marital-status"
                                label={t('Marital status')}
                                options={options.maritalStatuses}
                                value={form.data.employee.marital_status_id}
                                error={
                                    form.errors['employee.marital_status_id']
                                }
                                direction={i18n.dir()}
                                onValueChange={(value) =>
                                    setEmployeeValue('marital_status_id', value)
                                }
                            />
                            <LookupSelect
                                id="employee-religion"
                                label={t('Religion')}
                                options={options.religions}
                                value={form.data.employee.religion_id}
                                error={form.errors['employee.religion_id']}
                                direction={i18n.dir()}
                                onValueChange={(value) =>
                                    setEmployeeValue('religion_id', value)
                                }
                            />
                            <LookupSelect
                                id="employee-special-need"
                                label={t('Special need')}
                                options={options.specialNeeds}
                                value={form.data.employee.special_need_id}
                                error={form.errors['employee.special_need_id']}
                                direction={i18n.dir()}
                                onValueChange={(value) =>
                                    setEmployeeValue('special_need_id', value)
                                }
                            />
                            <LookupSelect
                                id="employee-place-of-birth"
                                label={t('Place of birth')}
                                options={options.nationalities}
                                value={form.data.employee.place_of_birth_id}
                                error={
                                    form.errors['employee.place_of_birth_id']
                                }
                                direction={i18n.dir()}
                                onValueChange={(value) =>
                                    setEmployeeValue('place_of_birth_id', value)
                                }
                            />
                            <TextField
                                id="employee-home-telephone"
                                label={t('Home telephone number')}
                                type="tel"
                                value={form.data.employee.home_telephone_number}
                                error={
                                    form.errors[
                                        'employee.home_telephone_number'
                                    ]
                                }
                                onChange={(value) =>
                                    setEmployeeValue(
                                        'home_telephone_number',
                                        value,
                                    )
                                }
                            />
                            <TextField
                                id="employee-home-country-identity"
                                label={t('Home country identity')}
                                value={form.data.employee.home_country_identity}
                                error={
                                    form.errors[
                                        'employee.home_country_identity'
                                    ]
                                }
                                onChange={(value) =>
                                    setEmployeeValue(
                                        'home_country_identity',
                                        value,
                                    )
                                }
                            />
                            <TextField
                                id="employee-blood-type"
                                label={t('Blood type')}
                                value={form.data.employee.blood_type}
                                error={form.errors['employee.blood_type']}
                                onChange={(value) =>
                                    setEmployeeValue('blood_type', value)
                                }
                            />
                        </div>

                        <OptionalSectionToggle
                            id="include-address"
                            checked={includeAddress}
                            label={t('Add address')}
                            onCheckedChange={setIncludeAddress}
                        />
                        {includeAddress ? (
                            <div className="border-border/70 grid gap-5 border-t pt-6 md:grid-cols-2">
                                <TextField
                                    id="address-short-address"
                                    label={t('Short address')}
                                    value={form.data.address.short_address}
                                    error={form.errors['address.short_address']}
                                    required
                                    onChange={(value) =>
                                        setAddressValue('short_address', value)
                                    }
                                />
                                <TextField
                                    id="address-building-number"
                                    label={t('Building number')}
                                    value={form.data.address.building_number}
                                    error={
                                        form.errors['address.building_number']
                                    }
                                    onChange={(value) =>
                                        setAddressValue(
                                            'building_number',
                                            value,
                                        )
                                    }
                                />
                                <TextField
                                    id="address-street"
                                    label={t('Street')}
                                    value={form.data.address.street}
                                    error={form.errors['address.street']}
                                    onChange={(value) =>
                                        setAddressValue('street', value)
                                    }
                                />
                                <TextField
                                    id="address-secondary-number"
                                    label={t('Secondary number')}
                                    value={form.data.address.secondary_number}
                                    error={
                                        form.errors['address.secondary_number']
                                    }
                                    onChange={(value) =>
                                        setAddressValue(
                                            'secondary_number',
                                            value,
                                        )
                                    }
                                />
                                <TextField
                                    id="address-district"
                                    label={t('District')}
                                    value={form.data.address.district}
                                    error={form.errors['address.district']}
                                    onChange={(value) =>
                                        setAddressValue('district', value)
                                    }
                                />
                                <TextField
                                    id="address-postal-code"
                                    label={t('Postal code')}
                                    value={form.data.address.postal_code}
                                    error={form.errors['address.postal_code']}
                                    onChange={(value) =>
                                        setAddressValue('postal_code', value)
                                    }
                                />
                                <TextField
                                    id="address-city"
                                    label={t('City')}
                                    value={form.data.address.city}
                                    error={form.errors['address.city']}
                                    onChange={(value) =>
                                        setAddressValue('city', value)
                                    }
                                />
                            </div>
                        ) : null}

                        <OptionalSectionToggle
                            id="include-rank"
                            checked={includeRank}
                            label={t('Add current rank')}
                            onCheckedChange={setIncludeRank}
                        />
                        {includeRank ? (
                            <div className="border-border/70 grid gap-5 border-t pt-6 md:grid-cols-2">
                                <RankTypeSelect
                                    id="rank-type"
                                    label={t('Rank type')}
                                    options={options.rankTypes}
                                    value={form.data.rank.type}
                                    error={form.errors['rank.type']}
                                    required
                                    direction={i18n.dir()}
                                    onValueChange={(value) =>
                                        setRankValue('type', value)
                                    }
                                />
                                {form.data.rank.type === 'academic' ? (
                                    <LookupSelect
                                        id="academic-rank"
                                        label={t('Academic rank')}
                                        options={options.academicRanks}
                                        value={form.data.rank.academic_rank_id}
                                        error={
                                            form.errors['rank.academic_rank_id']
                                        }
                                        required
                                        direction={i18n.dir()}
                                        onValueChange={(value) =>
                                            setRankValue(
                                                'academic_rank_id',
                                                value,
                                            )
                                        }
                                    />
                                ) : null}
                                {form.data.rank.type === 'administrative' ? (
                                    <LookupSelect
                                        id="administrative-rank"
                                        label={t('Administrative rank')}
                                        options={options.administrativeRanks}
                                        value={
                                            form.data.rank
                                                .administrative_rank_id
                                        }
                                        error={
                                            form.errors[
                                                'rank.administrative_rank_id'
                                            ]
                                        }
                                        required
                                        direction={i18n.dir()}
                                        onValueChange={(value) =>
                                            setRankValue(
                                                'administrative_rank_id',
                                                value,
                                            )
                                        }
                                    />
                                ) : null}
                            </div>
                        ) : null}

                        <div className="border-border/70 space-y-4 border-t pt-6">
                            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h3 className="text-sm font-medium">
                                        {t('Qualifications')}
                                    </h3>
                                    <p className="text-muted-foreground text-sm">
                                        {t(
                                            'Optional qualification records can also be added later from the employee profile.',
                                        )}
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="w-full sm:w-auto"
                                    onClick={() =>
                                        form.setData('qualifications', [
                                            ...form.data.qualifications,
                                            emptyQualification(),
                                        ])
                                    }
                                >
                                    <Plus aria-hidden="true" />
                                    {t('Add qualification')}
                                </Button>
                            </div>

                            {form.data.qualifications.map(
                                (qualification, index) => (
                                    <QualificationFields
                                        key={index}
                                        index={index}
                                        qualification={qualification}
                                        options={options}
                                        errors={form.errors}
                                        direction={i18n.dir()}
                                        language={i18n.language}
                                        onValueChange={setQualificationValue}
                                        onRemove={() =>
                                            form.setData(
                                                'qualifications',
                                                form.data.qualifications.filter(
                                                    (
                                                        _qualification,
                                                        qualificationIndex,
                                                    ) =>
                                                        qualificationIndex !==
                                                        index,
                                                ),
                                            )
                                        }
                                    />
                                ),
                            )}
                        </div>
                    </CardContent>
                    <CardFooter className="border-border/70 flex-col-reverse justify-between gap-3 border-t pt-6 sm:flex-row sm:items-center">
                        <Button
                            type="button"
                            variant="outline"
                            className="w-full sm:w-auto"
                            disabled={form.processing}
                            onClick={cancel}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button
                            type="submit"
                            className="w-full sm:w-auto"
                            disabled={form.processing}
                        >
                            <Save aria-hidden="true" />
                            {t('Save employee')}
                        </Button>
                    </CardFooter>
                </Card>
            </form>

            <Dialog
                open={isConfirmationOpen}
                onOpenChange={setIsConfirmationOpen}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('Create employee?')}</DialogTitle>
                        <DialogDescription>
                            {t(
                                'The employee account and the supplied employment records will be created together.',
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setIsConfirmationOpen(false)}
                        >
                            {t('Cancel')}
                        </Button>
                        <Button
                            type="button"
                            disabled={form.processing}
                            onClick={submit}
                        >
                            {t('Create employee')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog
                open={isDiscardConfirmationOpen}
                onOpenChange={setIsDiscardConfirmationOpen}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('Discard changes?')}</DialogTitle>
                        <DialogDescription>
                            {t(
                                'Your unsaved employee information will be lost.',
                            )}
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setIsDiscardConfirmationOpen(false)}
                        >
                            {t('Keep editing')}
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={discardChanges}
                        >
                            {t('Discard changes')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

type TextFieldProps = Pick<
    ComponentProps<typeof Input>,
    'inputMode' | 'max' | 'maxLength' | 'min' | 'minLength' | 'pattern'
> & {
    id: string;
    label: string;
    value: string;
    error?: string;
    type?: 'date' | 'email' | 'tel' | 'text';
    required?: boolean;
    disabled?: boolean;
    direction?: 'ltr' | 'rtl';
    language?: string;
    onChange?: (value: string) => void;
};

function TextField({
    id,
    label,
    value,
    error,
    type = 'text',
    required = false,
    disabled = false,
    direction,
    language,
    inputMode,
    max,
    maxLength,
    min,
    minLength,
    pattern,
    onChange,
}: TextFieldProps) {
    return (
        <div className="space-y-2">
            <Label htmlFor={id}>
                {label}
                {required ? <span aria-hidden="true"> *</span> : null}
            </Label>
            <Input
                id={id}
                type={type}
                value={value}
                required={required}
                disabled={disabled}
                dir={direction}
                lang={language}
                inputMode={inputMode}
                max={max}
                maxLength={maxLength}
                min={min}
                minLength={minLength}
                pattern={pattern}
                aria-invalid={Boolean(error)}
                onChange={(event) => onChange?.(event.target.value)}
            />
            <InputError message={error} />
        </div>
    );
}

type LookupSelectProps = {
    id: string;
    label: string;
    options: HREmployeeOnboardingOption[];
    value: number | null;
    error?: string;
    required?: boolean;
    direction: 'ltr' | 'rtl';
    onValueChange: (value: number | null) => void;
};

function LookupSelect({
    id,
    label,
    options,
    value,
    error,
    required = false,
    direction,
    onValueChange,
}: LookupSelectProps) {
    const { t } = useTranslation();

    return (
        <div className="space-y-2">
            <Label htmlFor={id}>
                {label}
                {required ? <span aria-hidden="true"> *</span> : null}
            </Label>
            <Select
                dir={direction}
                value={value?.toString() ?? emptySelectionValue}
                onValueChange={(selection) =>
                    onValueChange(
                        selection === emptySelectionValue
                            ? null
                            : Number(selection),
                    )
                }
            >
                <SelectTrigger
                    id={id}
                    aria-invalid={Boolean(error)}
                    className="w-full"
                >
                    <SelectValue placeholder={t('Select an option')} />
                </SelectTrigger>
                <SelectContent dir={direction} align="start">
                    {!required ? (
                        <SelectItem value={emptySelectionValue}>
                            {t('Not selected')}
                        </SelectItem>
                    ) : null}
                    {options.map((option) => (
                        <SelectItem
                            key={option.id}
                            value={option.id.toString()}
                        >
                            {option.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </div>
    );
}

type RankTypeSelectProps = {
    id: string;
    label: string;
    options: HREmployeeOnboardingRankTypeOption[];
    value: 'academic' | 'administrative' | null;
    error?: string;
    required?: boolean;
    direction: 'ltr' | 'rtl';
    onValueChange: (value: 'academic' | 'administrative' | null) => void;
};

function RankTypeSelect({
    id,
    label,
    options,
    value,
    error,
    required = false,
    direction,
    onValueChange,
}: RankTypeSelectProps) {
    const { t } = useTranslation();

    return (
        <div className="space-y-2">
            <Label htmlFor={id}>
                {label}
                {required ? <span aria-hidden="true"> *</span> : null}
            </Label>
            <Select
                dir={direction}
                value={value ?? emptySelectionValue}
                onValueChange={(selection) =>
                    onValueChange(
                        selection === emptySelectionValue
                            ? null
                            : (selection as 'academic' | 'administrative'),
                    )
                }
            >
                <SelectTrigger
                    id={id}
                    aria-invalid={Boolean(error)}
                    className="w-full"
                >
                    <SelectValue placeholder={t('Select an option')} />
                </SelectTrigger>
                <SelectContent dir={direction} align="start">
                    {!required ? (
                        <SelectItem value={emptySelectionValue}>
                            {t('Not selected')}
                        </SelectItem>
                    ) : null}
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
            <InputError message={error} />
        </div>
    );
}

type OptionalSectionToggleProps = {
    id: string;
    label: string;
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
};

function OptionalSectionToggle({
    id,
    label,
    checked,
    onCheckedChange,
}: OptionalSectionToggleProps) {
    return (
        <div className="flex items-center gap-3">
            <Checkbox
                id={id}
                checked={checked}
                onCheckedChange={(value) => onCheckedChange(value === true)}
            />
            <Label htmlFor={id}>{label}</Label>
        </div>
    );
}

type QualificationFieldsProps = {
    index: number;
    qualification: HREmployeeOnboardingQualificationFormData;
    options: HREmployeeOnboardingFormOptions;
    errors: Record<string, string>;
    direction: 'ltr' | 'rtl';
    language: string;
    onValueChange: (
        index: number,
        field: keyof HREmployeeOnboardingQualificationFormData,
        value: boolean | number | string | null,
    ) => void;
    onRemove: () => void;
};

function QualificationFields({
    index,
    qualification,
    options,
    errors,
    direction,
    language,
    onValueChange,
    onRemove,
}: QualificationFieldsProps) {
    const { t } = useTranslation();
    const fieldError = (
        field: keyof HREmployeeOnboardingQualificationFormData,
    ) => errors[`qualifications.${index}.${field}`];

    return (
        <Card className="border-border/70 bg-background shadow-none">
            <CardHeader className="flex-row items-start justify-between gap-4">
                <div>
                    <CardTitle className="text-base">
                        {t('Qualification')} {index + 1}
                    </CardTitle>
                    <CardDescription>
                        {t('Provide the education or credential details.')}
                    </CardDescription>
                </div>
                <Button
                    type="button"
                    size="icon"
                    variant="outline"
                    aria-label={t('Remove qualification')}
                    onClick={onRemove}
                >
                    <Trash2 aria-hidden="true" />
                </Button>
            </CardHeader>
            <CardContent className="grid gap-5 md:grid-cols-2">
                <LookupSelect
                    id={`qualification-${index}-major`}
                    label={t('Major / specialty')}
                    options={options.qualification.specialities}
                    value={qualification.major_id}
                    error={fieldError('major_id')}
                    required
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'major_id', value)
                    }
                />
                <LookupSelect
                    id={`qualification-${index}-minor`}
                    label={t('Minor / specialty')}
                    options={options.qualification.specialities}
                    value={qualification.minor_id}
                    error={fieldError('minor_id')}
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'minor_id', value)
                    }
                />
                <LookupSelect
                    id={`qualification-${index}-degree`}
                    label={t('Scientific degree')}
                    options={options.qualification.scientific_degrees}
                    value={qualification.scientific_degree_id}
                    error={fieldError('scientific_degree_id')}
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'scientific_degree_id', value)
                    }
                />
                <LookupSelect
                    id={`qualification-${index}-sublevel`}
                    label={t('Educational sublevel')}
                    options={options.qualification.educational_sublevels}
                    value={qualification.educational_sublevel_id}
                    error={fieldError('educational_sublevel_id')}
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'educational_sublevel_id', value)
                    }
                />
                <LookupSelect
                    id={`qualification-${index}-included-specialty`}
                    label={t('Included specialization')}
                    options={options.qualification.included_specializations}
                    value={qualification.included_specialty_id}
                    error={fieldError('included_specialty_id')}
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'included_specialty_id', value)
                    }
                />
                <TextField
                    id={`qualification-${index}-institution`}
                    label={t('Institution name')}
                    value={qualification.institution_name}
                    error={fieldError('institution_name')}
                    onChange={(value) =>
                        onValueChange(index, 'institution_name', value)
                    }
                />
                <TextField
                    id={`qualification-${index}-college`}
                    label={t('College name')}
                    value={qualification.college_name}
                    error={fieldError('college_name')}
                    onChange={(value) =>
                        onValueChange(index, 'college_name', value)
                    }
                />
                <TextField
                    id={`qualification-${index}-graduation-date`}
                    label={t('Graduation date')}
                    type="date"
                    value={qualification.graduation_date}
                    error={fieldError('graduation_date')}
                    direction={direction}
                    language={language}
                    onChange={(value) =>
                        onValueChange(index, 'graduation_date', value)
                    }
                />
                <LookupSelect
                    id={`qualification-${index}-graduation-country`}
                    label={t('Graduation country')}
                    options={options.qualification.countries}
                    value={qualification.graduation_country_id}
                    error={fieldError('graduation_country_id')}
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'graduation_country_id', value)
                    }
                />
                <LookupSelect
                    id={`qualification-${index}-rating`}
                    label={t('Rating')}
                    options={options.qualification.ratings}
                    value={qualification.rating_id}
                    error={fieldError('rating_id')}
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'rating_id', value)
                    }
                />
                <TextField
                    id={`qualification-${index}-gpa`}
                    label={t('GPA')}
                    value={qualification.gpa}
                    error={fieldError('gpa')}
                    onChange={(value) => onValueChange(index, 'gpa', value)}
                />
                <LookupSelect
                    id={`qualification-${index}-gpa-type`}
                    label={t('GPA type')}
                    options={options.qualification.gpa_types}
                    value={qualification.gpa_type_id}
                    error={fieldError('gpa_type_id')}
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'gpa_type_id', value)
                    }
                />
                <LookupSelect
                    id={`qualification-${index}-study-type`}
                    label={t('Study type')}
                    options={options.qualification.study_types}
                    value={qualification.study_type_id}
                    error={fieldError('study_type_id')}
                    direction={direction}
                    onValueChange={(value) =>
                        onValueChange(index, 'study_type_id', value)
                    }
                />
                <TextField
                    id={`qualification-${index}-city`}
                    label={t('City')}
                    value={qualification.city}
                    error={fieldError('city')}
                    onChange={(value) => onValueChange(index, 'city', value)}
                />
                <div className="flex items-center gap-3 md:col-span-2">
                    <Checkbox
                        id={`qualification-${index}-latest`}
                        checked={qualification.is_last_qualification}
                        onCheckedChange={(value) =>
                            onValueChange(
                                index,
                                'is_last_qualification',
                                value === true,
                            )
                        }
                    />
                    <Label htmlFor={`qualification-${index}-latest`}>
                        {t('This is the latest qualification')}
                    </Label>
                </div>
            </CardContent>
        </Card>
    );
}

function emptyFormData(
    options: HREmployeeOnboardingFormOptions,
): HREmployeeOnboardingFormData {
    return {
        employee: {
            employee_code: '',
            first_name_ar: '',
            middle_name_ar: '',
            third_name_ar: '',
            last_name_ar: '',
            first_name_en: '',
            middle_name_en: '',
            third_name_en: '',
            last_name_en: '',
            gender_id: null,
            nationality_id: null,
            category_id: null,
            department_id: null,
            email: '',
            date_of_birth: '',
            joining_date: '',
            head_id: null,
            marital_status_id: null,
            religion_id: null,
            special_need_id: null,
            place_of_birth_id: null,
            phone: '',
            home_telephone_number: '',
            home_country_identity: '',
            blood_type: '',
        },
        identity: {
            type: null,
            identity_number: '',
            place_of_issue: '',
            issue_date: '',
            expiry_date: '',
        },
        passport: {
            type: options.passportIdentityType.id,
            identity_number: '',
            place_of_issue: '',
            issue_date: '',
            expiry_date: '',
        },
        job_title_id: null,
        organization_id: null,
        leave_policy_id: null,
        address: {
            short_address: '',
            building_number: '',
            street: '',
            secondary_number: '',
            district: '',
            postal_code: '',
            city: '',
        },
        rank: {
            type: null,
            academic_rank_id: null,
            administrative_rank_id: null,
        },
        qualifications: [],
    };
}

function emptyQualification(): HREmployeeOnboardingQualificationFormData {
    return {
        major_id: null,
        minor_id: null,
        educational_sublevel_id: null,
        included_specialty_id: null,
        institution_name: '',
        college_name: '',
        scientific_degree_id: null,
        graduation_date: '',
        graduation_country_id: null,
        is_last_qualification: false,
        rating_id: null,
        gpa: '',
        gpa_type_id: null,
        study_type_id: null,
        city: '',
    };
}
