import { type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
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
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import type { HRShortLeaveIndexPageProps } from '@/types';

export type HRShortLeaveFilterValues = {
    employeeId: string;
    departmentId: string;
    genderId: string;
    shortLeaveTypeId: string;
    status: string;
    startDate: string;
    endDate: string;
};

type HRShortLeaveRequestFilterSheetProps = {
    filterOptions: HRShortLeaveIndexPageProps['filterOptions'];
    onApply: () => void;
    onClear: () => void;
    onOpenChange: (open: boolean) => void;
    onValuesChange: (
        update: (current: HRShortLeaveFilterValues) => HRShortLeaveFilterValues,
    ) => void;
    open: boolean;
    values: HRShortLeaveFilterValues;
};

export function HRShortLeaveRequestFilterSheet({
    filterOptions,
    onApply,
    onClear,
    onOpenChange,
    onValuesChange,
    open,
    values,
}: HRShortLeaveRequestFilterSheetProps) {
    const { i18n, t } = useTranslation();

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        onApply();
        onOpenChange(false);
    };

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side={i18n.dir() === 'rtl' ? 'left' : 'right'}
                dir={i18n.dir()}
                className="w-full overflow-y-auto sm:max-w-md"
            >
                <SheetHeader>
                    <SheetTitle>{t('Filter Short Leave requests')}</SheetTitle>
                    <SheetDescription>
                        {t(
                            'Refine the Short Leave request list by employee, organizational details, status, or dates.',
                        )}
                    </SheetDescription>
                </SheetHeader>

                <form
                    onSubmit={submit}
                    className="flex flex-1 flex-col gap-6 px-4 pb-4"
                >
                    <FilterSelect
                        id="hr-short-leave-employee"
                        label={t('Employee')}
                        options={filterOptions.employees.map((employee) => ({
                            label: `${employee.name} · ${employee.employeeCode}`,
                            value: String(employee.id),
                        }))}
                        value={values.employeeId}
                        onValueChange={(employeeId) =>
                            onValuesChange((current) => ({
                                ...current,
                                employeeId,
                            }))
                        }
                    />
                    <FilterSelect
                        id="hr-short-leave-department"
                        label={t('Department')}
                        options={filterOptions.departments.map(
                            (department) => ({
                                label: department.name,
                                value: String(department.id),
                            }),
                        )}
                        value={values.departmentId}
                        onValueChange={(departmentId) =>
                            onValuesChange((current) => ({
                                ...current,
                                departmentId,
                            }))
                        }
                    />
                    <FilterSelect
                        id="hr-short-leave-gender"
                        label={t('Gender')}
                        options={filterOptions.genders.map((gender) => ({
                            label: gender.name,
                            value: String(gender.id),
                        }))}
                        value={values.genderId}
                        onValueChange={(genderId) =>
                            onValuesChange((current) => ({
                                ...current,
                                genderId,
                            }))
                        }
                    />
                    <FilterSelect
                        id="hr-short-leave-type"
                        label={t('Short Leave type')}
                        options={filterOptions.shortLeaveTypes.map((type) => ({
                            label: type.name,
                            value: String(type.id),
                        }))}
                        value={values.shortLeaveTypeId}
                        onValueChange={(shortLeaveTypeId) =>
                            onValuesChange((current) => ({
                                ...current,
                                shortLeaveTypeId,
                            }))
                        }
                    />
                    <FilterSelect
                        id="hr-short-leave-status"
                        label={t('Status')}
                        options={filterOptions.statuses.map((status) => ({
                            label: t(`Short Leave status ${status}`),
                            value: status,
                        }))}
                        value={values.status}
                        onValueChange={(status) =>
                            onValuesChange((current) => ({
                                ...current,
                                status,
                            }))
                        }
                    />

                    <fieldset className="space-y-3">
                        <legend className="text-sm font-medium">
                            {t('Short Leave dates')}
                        </legend>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="hr-short-leave-start-date">
                                    {t('Start date')}
                                </Label>
                                <Input
                                    id="hr-short-leave-start-date"
                                    type="date"
                                    lang={i18n.language}
                                    dir="ltr"
                                    value={values.startDate}
                                    onChange={(event) =>
                                        onValuesChange((current) => ({
                                            ...current,
                                            startDate: event.target.value,
                                        }))
                                    }
                                />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="hr-short-leave-end-date">
                                    {t('End date')}
                                </Label>
                                <Input
                                    id="hr-short-leave-end-date"
                                    type="date"
                                    lang={i18n.language}
                                    dir="ltr"
                                    value={values.endDate}
                                    onChange={(event) =>
                                        onValuesChange((current) => ({
                                            ...current,
                                            endDate: event.target.value,
                                        }))
                                    }
                                />
                            </div>
                        </div>
                    </fieldset>

                    <SheetFooter className="px-0">
                        <Button type="submit">{t('Apply filters')}</Button>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClear}
                        >
                            {t('Clear filters')}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    );
}

function FilterSelect({
    id,
    label,
    onValueChange,
    options,
    value,
}: {
    id: string;
    label: string;
    onValueChange: (value: string) => void;
    options: Array<{ label: string; value: string }>;
    value: string;
}) {
    const { i18n, t } = useTranslation();

    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            <Select
                value={value || 'all'}
                onValueChange={(nextValue) =>
                    onValueChange(nextValue === 'all' ? '' : nextValue)
                }
            >
                <SelectTrigger id={id} className="w-full">
                    <SelectValue placeholder={t('All')} />
                </SelectTrigger>
                <SelectContent dir={i18n.dir()}>
                    <SelectItem value="all">{t('All')}</SelectItem>
                    {options.map((option) => (
                        <SelectItem key={option.value} value={option.value}>
                            {option.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
