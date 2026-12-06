import { Link, router, useForm } from '@inertiajs/react';
import type { FormDataKeys, FormDataValues } from '@inertiajs/core';
import { CircleAlert, FilePenLine, IdCard, Plus, Save } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

import { AppPage } from '@/components/app-page';
import { QualificationAttachmentsCard } from '@/components/qualification/qualification-attachments-card';
import InputError from '@/components/input-error';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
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
import { edit as editEmployee } from '@/routes/hr/employees';
import {
    create as createIdentity,
    edit as editIdentity,
    index as identitiesIndex,
    store as storeIdentity,
    update as updateIdentity,
} from '@/routes/hr/employees/identities';
import identityAttachments from '@/routes/hr/employees/identities/attachments';
import type {
    HREmployeeEditOption,
    HREmployeeIdentity,
    HREmployeeIdentityAttachment,
    HREmployeeIdentityFormData,
    HREmployeeReference,
} from '@/types';

type HREmployeeIdentitiesIndexPageProps = {
    employee: HREmployeeReference;
    identities: HREmployeeIdentity[];
};

export function HREmployeeIdentitiesIndexPage({
    employee,
    identities,
}: HREmployeeIdentitiesIndexPageProps) {
    const { i18n, t } = useTranslation();

    return (
        <AppPage dir={i18n.dir()}>
            <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div className="space-y-1">
                    <h1 className="text-foreground text-xl font-semibold tracking-tight">
                        {t('Employee identities')}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        {t(
                            'Manage Iqama and Passport records for {{employee}}.',
                            {
                                employee: employee.name,
                            },
                        )}
                    </p>
                </div>
                <div className="flex flex-col gap-2 sm:flex-row">
                    <Button asChild variant="outline">
                        <Link href={editEmployee(employee.id)}>
                            {t('Back to employee')}
                        </Link>
                    </Button>
                    <Button asChild>
                        <Link href={createIdentity(employee.id)}>
                            <Plus className="size-4" aria-hidden="true" />
                            {t('Add identity')}
                        </Link>
                    </Button>
                </div>
            </header>

            <Card className="border-border/80 bg-sidebar shadow-xs">
                <CardHeader>
                    <CardTitle>{t('Identity records')}</CardTitle>
                    <CardDescription>
                        {t(
                            'Only Iqama and Passport identity records are managed here.',
                        )}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {identities.length === 0 ? (
                        <div className="border-border rounded-lg border border-dashed px-4 py-10 text-center">
                            <IdCard
                                className="text-muted-foreground mx-auto size-8"
                                aria-hidden="true"
                            />
                            <p className="text-foreground mt-3 font-medium">
                                {t('No identity records')}
                            </p>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {t(
                                    'Add an Iqama or Passport record for this employee.',
                                )}
                            </p>
                        </div>
                    ) : (
                        <div className="divide-border divide-y">
                            {identities.map((identity) => (
                                <div
                                    key={identity.id}
                                    className="flex flex-col gap-4 py-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <div className="space-y-1">
                                        <Badge variant="secondary">
                                            {identity.identityTypeName ??
                                                t('Identity')}
                                        </Badge>
                                        <p
                                            className="text-foreground font-medium"
                                            dir="ltr"
                                        >
                                            {identity.identityNumber}
                                        </p>
                                        <p className="text-muted-foreground text-sm">
                                            {identity.expiryDate
                                                ? t('Expires {{date}}', {
                                                      date: identity.expiryDate,
                                                  })
                                                : t('No expiry date')}
                                        </p>
                                    </div>
                                    <Button asChild variant="outline">
                                        <Link
                                            href={editIdentity({
                                                employee: employee.id,
                                                identity: identity.id,
                                            })}
                                        >
                                            <FilePenLine
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                            {t('Edit identity')}
                                        </Link>
                                    </Button>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </AppPage>
    );
}

type HREmployeeIdentityFormProps = {
    employee: HREmployeeReference;
    identity?: HREmployeeIdentity;
    identityTypes?: HREmployeeEditOption[];
};

export function HREmployeeIdentityForm({
    employee,
    identity,
    identityTypes = [],
}: HREmployeeIdentityFormProps) {
    const { i18n, t } = useTranslation();
    const form = useForm<HREmployeeIdentityFormData>(
        toIdentityFormData(identity),
    );
    const attachmentsForm = useForm<{ attachments: File[] }>({
        attachments: [],
    });
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);
    const [attachmentInputKey, setAttachmentInputKey] = useState(0);
    const [removingAttachmentId, setRemovingAttachmentId] = useState<
        number | null
    >(null);
    const isEditing = identity !== undefined;

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setIsConfirmOpen(true);
    };

    const save = () => {
        setIsConfirmOpen(false);
        const options = {
            preserveScroll: true,
            preserveState: 'errors' as const,
        };

        if (identity) {
            form.put(
                updateIdentity({
                    employee: employee.id,
                    identity: identity.id,
                }).url,
                {
                    ...options,
                    onSuccess: () => {
                        if (attachmentsForm.data.attachments.length === 0) {
                            return;
                        }

                        attachmentsForm.post(
                            identityAttachments.store({
                                employee,
                                identity,
                            }).url,
                            {
                                forceFormData: true,
                                preserveScroll: true,
                                onSuccess: resetAttachments,
                            },
                        );
                    },
                },
            );

            return;
        }

        form.post(storeIdentity(employee.id).url, options);
    };

    const setField = <Key extends FormDataKeys<HREmployeeIdentityFormData>>(
        key: Key,
        value: FormDataValues<HREmployeeIdentityFormData, Key>,
    ) => {
        form.setData(key, value);
        form.clearErrors(key);
    };

    const setAttachments = (attachments: File[]) => {
        attachmentsForm.setData('attachments', attachments);
        attachmentsForm.clearErrors('attachments');
    };

    const resetAttachments = () => {
        attachmentsForm.reset('attachments');
        setAttachmentInputKey((key) => key + 1);
    };

    const removeSelectedAttachment = (attachmentIndex: number) => {
        setAttachments(
            attachmentsForm.data.attachments.filter(
                (_attachment, index) => index !== attachmentIndex,
            ),
        );
    };

    const removeExistingAttachment = (
        attachment: HREmployeeIdentityAttachment,
    ) => {
        if (!identity) {
            return;
        }

        setRemovingAttachmentId(attachment.id);
        router.delete(
            identityAttachments.destroy({
                employee,
                identity,
                media: attachment,
            }).url,
            {
                preserveScroll: true,
                onFinish: () => setRemovingAttachmentId(null),
            },
        );
    };

    return (
        <AppPage dir={i18n.dir()}>
            <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div className="space-y-1">
                    <h1 className="text-foreground text-xl font-semibold tracking-tight">
                        {isEditing ? t('Edit identity') : t('Add identity')}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        {t('Store identity information for {{employee}}.', {
                            employee: employee.name,
                        })}
                    </p>
                </div>
                <Button asChild variant="outline" className="w-full sm:w-auto">
                    <Link href={identitiesIndex(employee.id)}>
                        {t('Back to identities')}
                    </Link>
                </Button>
            </header>

            <form onSubmit={submit} className="space-y-6">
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
                        <CardTitle>{t('Identity details')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Iqama numbers require exactly 10 digits and a future expiry date.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        {isEditing ? (
                            <div className="space-y-2">
                                <Label>{t('Identity type')}</Label>
                                <Input
                                    value={identity.identityTypeName ?? ''}
                                    disabled
                                />
                            </div>
                        ) : (
                            <IdentityTypeSelect
                                error={form.errors.identity_type_id}
                                options={identityTypes}
                                value={form.data.identity_type_id}
                                onChange={(value) =>
                                    setField('identity_type_id', Number(value))
                                }
                            />
                        )}
                        <IdentityField
                            error={form.errors.identity_number}
                            id="identity-number"
                            label={t('Identity number')}
                            onChange={(value) =>
                                setField('identity_number', value)
                            }
                            required
                            value={form.data.identity_number}
                        />
                        <IdentityField
                            error={form.errors.place_of_issue}
                            id="place-of-issue"
                            label={t('Place of issue')}
                            onChange={(value) =>
                                setField('place_of_issue', value || null)
                            }
                            value={form.data.place_of_issue ?? ''}
                        />
                        <IdentityField
                            error={form.errors.issue_date}
                            id="issue-date"
                            label={t('Issue date')}
                            onChange={(value) =>
                                setField('issue_date', value || null)
                            }
                            type="date"
                            value={form.data.issue_date ?? ''}
                        />
                        <IdentityField
                            error={form.errors.expiry_date}
                            id="expiry-date"
                            label={t('Expiry date')}
                            onChange={(value) => setField('expiry_date', value)}
                            required
                            type="date"
                            value={form.data.expiry_date}
                        />
                    </CardContent>
                </Card>

                {identity ? (
                    <QualificationAttachmentsCard
                        context="identity"
                        attachments={attachmentsForm.data.attachments}
                        attachmentError={attachmentsForm.errors.attachments}
                        existingAttachments={identity.attachments}
                        existingAttachmentViewUrl={(attachment) =>
                            identityAttachments.show({
                                employee,
                                identity,
                                media: attachment,
                            }).url
                        }
                        inputKey={attachmentInputKey}
                        disabled={form.processing || attachmentsForm.processing}
                        removingAttachmentId={removingAttachmentId}
                        getAttachmentError={(index) =>
                            attachmentsForm.errors[`attachments.${index}`]
                        }
                        onAttachmentsChange={setAttachments}
                        onRemoveSelectedAttachment={removeSelectedAttachment}
                        onRemoveExistingAttachment={removeExistingAttachment}
                    />
                ) : null}

                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Button
                        asChild
                        variant="outline"
                        className="w-full sm:w-auto"
                    >
                        <Link href={identitiesIndex(employee.id)}>
                            {t('Cancel')}
                        </Link>
                    </Button>
                    <Button
                        type="submit"
                        className="w-full sm:w-auto"
                        disabled={form.processing || attachmentsForm.processing}
                    >
                        <Save className="size-4" aria-hidden="true" />
                        {form.processing || attachmentsForm.processing
                            ? t('Saving changes')
                            : isEditing
                              ? t('Save identity')
                              : t('Add identity')}
                    </Button>
                </div>
            </form>

            <Dialog open={isConfirmOpen} onOpenChange={setIsConfirmOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {t('Confirm identity update')}
                        </DialogTitle>
                        <DialogDescription>
                            {t(
                                'Review the employee identity details before saving.',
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
                        <Button type="button" onClick={save}>
                            <IdCard className="size-4" aria-hidden="true" />
                            {isEditing ? t('Save identity') : t('Add identity')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppPage>
    );
}

function IdentityTypeSelect({
    error,
    onChange,
    options,
    value,
}: {
    error?: string;
    onChange: (value: string) => void;
    options: HREmployeeEditOption[];
    value: number | undefined;
}) {
    const { i18n, t } = useTranslation();

    return (
        <div className="space-y-2">
            <Label htmlFor="identity-type">{t('Identity type')}</Label>
            <Select value={value ? String(value) : ''} onValueChange={onChange}>
                <SelectTrigger
                    id="identity-type"
                    dir={i18n.dir()}
                    aria-invalid={Boolean(error)}
                    aria-required="true"
                >
                    <SelectValue placeholder={t('Select an option')} />
                </SelectTrigger>
                <SelectContent dir={i18n.dir()} align="start">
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

function IdentityField({
    error,
    id,
    label,
    onChange,
    required = false,
    type = 'text',
    value,
}: {
    error?: string;
    id: string;
    label: string;
    onChange: (value: string) => void;
    required?: boolean;
    type?: 'date' | 'text';
    value: string;
}) {
    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                type={type}
                dir="ltr"
                lang="en"
                value={value}
                required={required}
                aria-invalid={Boolean(error)}
                onChange={(event) => onChange(event.target.value)}
            />
            <InputError message={error} />
        </div>
    );
}

function toIdentityFormData(
    identity?: HREmployeeIdentity,
): HREmployeeIdentityFormData {
    return {
        identity_type_id: identity?.identityTypeId,
        identity_number: identity?.identityNumber ?? '',
        place_of_issue: identity?.placeOfIssue ?? null,
        issue_date: identity?.issueDate ?? null,
        expiry_date: identity?.expiryDate ?? '',
    };
}
