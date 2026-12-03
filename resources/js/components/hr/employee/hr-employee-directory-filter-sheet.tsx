import { type FormEvent } from 'react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import type { HREmployeeDirectoryFilterOptions } from '@/types';

export type HREmployeeDirectoryFilterValues = {
    search: string;
    entityIds: number[];
    departmentIds: number[];
    genderIds: number[];
    categoryIds: number[];
    nationalityIds: number[];
    scientificDegreeIds: number[];
    sponsorshipIds: number[];
    isActive: 'all' | 'active' | 'inactive';
    employmentStartDate: string;
    employmentEndDate: string;
};

const jobStatuses = ['all', 'active', 'inactive'] as const;

type HREmployeeDirectoryFilterSheetProps = {
    filterOptions: HREmployeeDirectoryFilterOptions;
    onApply: () => void;
    onClear: () => void;
    onOpenChange: (open: boolean) => void;
    onValuesChange: (
        update: (
            current: HREmployeeDirectoryFilterValues,
        ) => HREmployeeDirectoryFilterValues,
    ) => void;
    open: boolean;
    values: HREmployeeDirectoryFilterValues;
};

export function HREmployeeDirectoryFilterSheet({
    filterOptions,
    onApply,
    onClear,
    onOpenChange,
    onValuesChange,
    open,
    values,
}: HREmployeeDirectoryFilterSheetProps) {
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
                    <SheetTitle>{t('Filter employees')}</SheetTitle>
                    <SheetDescription>
                        {t(
                            'Refine the employee directory using one or more filters.',
                        )}
                    </SheetDescription>
                </SheetHeader>

                <form
                    onSubmit={submit}
                    className="flex flex-1 flex-col gap-6 px-4 pb-4"
                >
                    <div className="space-y-2">
                        <Label htmlFor="hr-employee-search">
                            {t('Search employees')}
                        </Label>
                        <Input
                            id="hr-employee-search"
                            value={values.search}
                            onChange={(event) =>
                                onValuesChange((current) => ({
                                    ...current,
                                    search: event.target.value,
                                }))
                            }
                            placeholder={t('Name, code, phone, or email')}
                            maxLength={100}
                            autoComplete="off"
                        />
                    </div>

                    <FilterOptionGroup
                        label={t('Entity')}
                        options={filterOptions.entities}
                        selectedIds={values.entityIds}
                        onSelectedIdsChange={(entityIds) =>
                            onValuesChange((current) => ({
                                ...current,
                                entityIds,
                            }))
                        }
                    />
                    <FilterOptionGroup
                        label={t('Department')}
                        options={filterOptions.departments}
                        selectedIds={values.departmentIds}
                        onSelectedIdsChange={(departmentIds) =>
                            onValuesChange((current) => ({
                                ...current,
                                departmentIds,
                            }))
                        }
                    />
                    <FilterOptionGroup
                        label={t('Gender')}
                        options={filterOptions.genders}
                        selectedIds={values.genderIds}
                        onSelectedIdsChange={(genderIds) =>
                            onValuesChange((current) => ({
                                ...current,
                                genderIds,
                            }))
                        }
                    />
                    <FilterOptionGroup
                        label={t('Category')}
                        options={filterOptions.categories}
                        selectedIds={values.categoryIds}
                        onSelectedIdsChange={(categoryIds) =>
                            onValuesChange((current) => ({
                                ...current,
                                categoryIds,
                            }))
                        }
                    />
                    <FilterOptionGroup
                        label={t('Nationality')}
                        options={filterOptions.nationalities}
                        selectedIds={values.nationalityIds}
                        onSelectedIdsChange={(nationalityIds) =>
                            onValuesChange((current) => ({
                                ...current,
                                nationalityIds,
                            }))
                        }
                    />
                    <FilterOptionGroup
                        label={t('Qualification')}
                        options={filterOptions.scientificDegrees}
                        selectedIds={values.scientificDegreeIds}
                        onSelectedIdsChange={(scientificDegreeIds) =>
                            onValuesChange((current) => ({
                                ...current,
                                scientificDegreeIds,
                            }))
                        }
                    />
                    <FilterOptionGroup
                        label={t('Sponsorship')}
                        options={filterOptions.sponsorships}
                        selectedIds={values.sponsorshipIds}
                        onSelectedIdsChange={(sponsorshipIds) =>
                            onValuesChange((current) => ({
                                ...current,
                                sponsorshipIds,
                            }))
                        }
                    />

                    <div className="space-y-2">
                        <Label htmlFor="hr-employee-status">
                            {t('Job status')}
                        </Label>
                        <Select
                            value={values.isActive}
                            onValueChange={(isActive) => {
                                if (!isJobStatus(isActive)) {
                                    return;
                                }

                                onValuesChange((current) => ({
                                    ...current,
                                    isActive,
                                }));
                            }}
                        >
                            <SelectTrigger
                                id="hr-employee-status"
                                className="w-full"
                            >
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent dir={i18n.dir()}>
                                <SelectItem value="all">
                                    {t('All statuses')}
                                </SelectItem>
                                <SelectItem value="active">
                                    {t('Active')}
                                </SelectItem>
                                <SelectItem value="inactive">
                                    {t('Inactive')}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <fieldset className="space-y-3">
                        <legend className="text-sm font-medium">
                            {t('Employment dates')}
                        </legend>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-2">
                                <Label htmlFor="hr-employment-start-date">
                                    {t('Start date')}
                                </Label>
                                <Input
                                    id="hr-employment-start-date"
                                    type="date"
                                    lang={i18n.language}
                                    dir="ltr"
                                    value={values.employmentStartDate}
                                    onChange={(event) =>
                                        onValuesChange((current) => ({
                                            ...current,
                                            employmentStartDate:
                                                event.target.value,
                                        }))
                                    }
                                />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="hr-employment-end-date">
                                    {t('End date')}
                                </Label>
                                <Input
                                    id="hr-employment-end-date"
                                    type="date"
                                    lang={i18n.language}
                                    dir="ltr"
                                    value={values.employmentEndDate}
                                    onChange={(event) =>
                                        onValuesChange((current) => ({
                                            ...current,
                                            employmentEndDate:
                                                event.target.value,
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

function isJobStatus(
    value: string,
): value is HREmployeeDirectoryFilterValues['isActive'] {
    return jobStatuses.some((status) => status === value);
}

function FilterOptionGroup({
    label,
    onSelectedIdsChange,
    options,
    selectedIds,
}: {
    label: string;
    onSelectedIdsChange: (selectedIds: number[]) => void;
    options: HREmployeeDirectoryFilterOptions['entities'];
    selectedIds: number[];
}) {
    const { t } = useTranslation();
    const allSelected =
        options.length > 0 && selectedIds.length === options.length;

    const toggle = (optionId: number, checked: boolean) => {
        onSelectedIdsChange(
            checked
                ? [...selectedIds, optionId]
                : selectedIds.filter((id) => id !== optionId),
        );
    };

    return (
        <fieldset className="space-y-3">
            <div className="flex items-center justify-between gap-3">
                <legend className="text-sm font-medium">{label}</legend>
                {options.length > 0 ? (
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={() =>
                            onSelectedIdsChange(
                                allSelected
                                    ? []
                                    : options.map((option) => option.id),
                            )
                        }
                    >
                        {allSelected ? t('Clear all') : t('Select all')}
                    </Button>
                ) : null}
            </div>
            {options.length > 0 ? (
                <div className="max-h-44 space-y-2 overflow-y-auto rounded-md border p-3">
                    {options.map((option) => {
                        const optionId = `${label}-${option.id}`;
                        const selected = selectedIds.includes(option.id);

                        return (
                            <label
                                key={option.id}
                                htmlFor={optionId}
                                className="hover:bg-muted flex cursor-pointer items-center gap-2 rounded-sm px-1 py-1 text-sm"
                            >
                                <Checkbox
                                    id={optionId}
                                    checked={selected}
                                    onCheckedChange={(checked) =>
                                        toggle(option.id, checked === true)
                                    }
                                />
                                <span>{option.name}</span>
                            </label>
                        );
                    })}
                </div>
            ) : (
                <p className="text-muted-foreground text-sm">
                    {t('No filter options are available.')}
                </p>
            )}
        </fieldset>
    );
}
