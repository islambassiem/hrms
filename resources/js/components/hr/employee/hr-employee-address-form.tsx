import { Link, useForm } from '@inertiajs/react';
import type { FormDataKeys, FormDataValues } from '@inertiajs/core';
import { CircleAlert, MapPin, Save } from 'lucide-react';
import type { FormEvent } from 'react';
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
import { edit as editEmployee } from '@/routes/hr/employees';
import {
    store as storeAddress,
    update as updateAddress,
} from '@/routes/hr/employees/address';
import type {
    HREmployeeAddress,
    HREmployeeAddressFormData,
    HREmployeeReference,
} from '@/types';

type HREmployeeAddressFormProps = {
    address: HREmployeeAddress | null;
    employee: HREmployeeReference;
};

export function HREmployeeAddressForm({
    address,
    employee,
}: HREmployeeAddressFormProps) {
    const { i18n, t } = useTranslation();
    const form = useForm<HREmployeeAddressFormData>(toFormData(address));
    const [isConfirmOpen, setIsConfirmOpen] = useState(false);
    const isEditing = address !== null;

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

        if (isEditing) {
            form.put(updateAddress(employee.id).url, options);

            return;
        }

        form.post(storeAddress(employee.id).url, options);
    };

    const setField = <Key extends FormDataKeys<HREmployeeAddressFormData>>(
        key: Key,
        value: FormDataValues<HREmployeeAddressFormData, Key>,
    ) => {
        form.setData(key, value);
        form.clearErrors(key);
    };

    return (
        <AppPage dir={i18n.dir()}>
            <header className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div className="space-y-1">
                    <h1 className="text-foreground text-xl font-semibold tracking-tight">
                        {t('Employee address')}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        {t(
                            'Manage the optional address record for {{employee}}.',
                            {
                                employee: employee.name,
                            },
                        )}
                    </p>
                </div>
                <Button asChild variant="outline" className="w-full sm:w-auto">
                    <Link href={editEmployee(employee.id)}>
                        {t('Back to employee')}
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
                        <CardTitle>{t('Address details')}</CardTitle>
                        <CardDescription>
                            {t(
                                'Store one current address record for this employee.',
                            )}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-5 md:grid-cols-2">
                        <AddressField
                            error={form.errors.short_address}
                            id="short-address"
                            label={t('Short address')}
                            onChange={(value) =>
                                setField('short_address', value)
                            }
                            required
                            value={form.data.short_address}
                        />
                        <AddressField
                            error={form.errors.city}
                            id="city"
                            label={t('City')}
                            onChange={(value) =>
                                setField('city', value || null)
                            }
                            value={form.data.city ?? ''}
                        />
                        <AddressField
                            error={form.errors.district}
                            id="district"
                            label={t('District')}
                            onChange={(value) =>
                                setField('district', value || null)
                            }
                            value={form.data.district ?? ''}
                        />
                        <AddressField
                            error={form.errors.street}
                            id="street"
                            label={t('Street')}
                            onChange={(value) =>
                                setField('street', value || null)
                            }
                            value={form.data.street ?? ''}
                        />
                        <AddressField
                            error={form.errors.building_number}
                            id="building-number"
                            label={t('Building number')}
                            onChange={(value) =>
                                setField('building_number', value || null)
                            }
                            value={form.data.building_number ?? ''}
                        />
                        <AddressField
                            error={form.errors.secondary_number}
                            id="secondary-number"
                            label={t('Secondary number')}
                            onChange={(value) =>
                                setField('secondary_number', value || null)
                            }
                            value={form.data.secondary_number ?? ''}
                        />
                        <AddressField
                            error={form.errors.postal_code}
                            id="postal-code"
                            label={t('Postal code')}
                            onChange={(value) =>
                                setField('postal_code', value || null)
                            }
                            value={form.data.postal_code ?? ''}
                        />
                    </CardContent>
                </Card>

                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Button
                        asChild
                        variant="outline"
                        className="w-full sm:w-auto"
                    >
                        <Link href={editEmployee(employee.id)}>
                            {t('Cancel')}
                        </Link>
                    </Button>
                    <Button
                        type="submit"
                        className="w-full sm:w-auto"
                        disabled={form.processing}
                    >
                        <Save className="size-4" aria-hidden="true" />
                        {form.processing
                            ? t('Saving changes')
                            : isEditing
                              ? t('Save address')
                              : t('Add address')}
                    </Button>
                </div>
            </form>

            <Dialog open={isConfirmOpen} onOpenChange={setIsConfirmOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{t('Confirm address update')}</DialogTitle>
                        <DialogDescription>
                            {t(
                                'Review the employee address details before saving.',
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
                            <MapPin className="size-4" aria-hidden="true" />
                            {isEditing ? t('Save address') : t('Add address')}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppPage>
    );
}

function AddressField({
    error,
    id,
    label,
    onChange,
    required = false,
    value,
}: {
    error?: string;
    id: string;
    label: string;
    onChange: (value: string) => void;
    required?: boolean;
    value: string;
}) {
    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            <Input
                id={id}
                value={value}
                required={required}
                aria-invalid={Boolean(error)}
                onChange={(event) => onChange(event.target.value)}
            />
            <InputError message={error} />
        </div>
    );
}

function toFormData(
    address: HREmployeeAddress | null,
): HREmployeeAddressFormData {
    return {
        short_address: address?.shortAddress ?? '',
        building_number: address?.buildingNumber ?? null,
        street: address?.street ?? null,
        secondary_number: address?.secondaryNumber ?? null,
        district: address?.district ?? null,
        postal_code: address?.postalCode ?? null,
        city: address?.city ?? null,
    };
}
