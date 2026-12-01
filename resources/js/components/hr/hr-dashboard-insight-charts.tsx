import { useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';
import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Tooltip,
    type ChartData,
    type ChartOptions,
} from 'chart.js';
import { Bar } from 'react-chartjs-2';

import type {
    HRCompanyComparisonItem,
    HRRequestsBreakdownItem,
} from '@/types/hr-dashboard';

ChartJS.register(CategoryScale, LinearScale, BarElement, Tooltip, Legend);

type ChartTheme = {
    border: string;
    chart1: string;
    chart2: string;
    chart3: string;
    mutedForeground: string;
};

function useChartTheme(): ChartTheme | null {
    const [theme, setTheme] = useState<ChartTheme | null>(null);

    useEffect(() => {
        const updateTheme = () => {
            const styles = getComputedStyle(document.documentElement);

            setTheme({
                border: styles.getPropertyValue('--border').trim(),
                chart1: styles.getPropertyValue('--chart-1').trim(),
                chart2: styles.getPropertyValue('--chart-2').trim(),
                chart3: styles.getPropertyValue('--chart-3').trim(),
                mutedForeground: styles
                    .getPropertyValue('--muted-foreground')
                    .trim(),
            });
        };

        updateTheme();

        const observer = new MutationObserver(updateTheme);

        observer.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class', 'style'],
        });

        return () => observer.disconnect();
    }, []);

    return theme;
}

export function HRRequestsBreakdownChart({
    items,
}: {
    items: HRRequestsBreakdownItem[];
}) {
    const { i18n, t } = useTranslation();
    const theme = useChartTheme();
    const direction = i18n.dir();

    if (theme === null) {
        return null;
    }

    const labels: Record<HRRequestsBreakdownItem['requestType'], string> = {
        leave: t('Leaves'),
        shortLeave: t('Short Leaves'),
        letter: t('Letters'),
        familyVisit: t('Family Visits'),
        visa: t('Visas'),
    };
    const data: ChartData<'bar', number[], string> = {
        labels: items.map((item) => labels[item.requestType]),
        datasets: [
            {
                backgroundColor: theme.chart1,
                data: items.map((item) => item.pendingCount),
                label: t('Pending'),
            },
            {
                backgroundColor: theme.chart2,
                data: items.map((item) => item.completedCount),
                label: t('Completed'),
            },
        ],
    };
    const options: ChartOptions<'bar'> = {
        locale: i18n.language,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: { color: theme.mutedForeground },
                rtl: direction === 'rtl',
                textDirection: direction,
            },
        },
        responsive: true,
        scales: {
            x: {
                grid: { color: theme.border },
                ticks: { color: theme.mutedForeground },
            },
            y: {
                beginAtZero: true,
                grid: { color: theme.border },
                ticks: {
                    color: theme.mutedForeground,
                    precision: 0,
                },
            },
        },
    };

    return (
        <div
            aria-label={t('Requests breakdown chart')}
            className="hidden h-72 md:block"
            dir={direction}
            role="img"
        >
            <Bar data={data} options={options} />
        </div>
    );
}

export function HRCompanyComparisonChart({
    items,
}: {
    items: HRCompanyComparisonItem[];
}) {
    const { i18n, t } = useTranslation();
    const theme = useChartTheme();
    const direction = i18n.dir();

    if (theme === null) {
        return null;
    }

    const data: ChartData<'bar', number[], string> = {
        labels: items.map((item) => item.companyName),
        datasets: [
            {
                backgroundColor: theme.chart1,
                data: items.map((item) => item.activeEmployees),
                label: t('Active employees'),
            },
            {
                backgroundColor: theme.chart2,
                data: items.map((item) => item.pendingRequests),
                label: t('Pending requests'),
            },
            {
                backgroundColor: theme.chart3,
                data: items.map((item) => item.employeesAwayToday),
                label: t('Away today'),
            },
        ],
    };
    const options: ChartOptions<'bar'> = {
        locale: i18n.language,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                labels: { color: theme.mutedForeground },
                rtl: direction === 'rtl',
                textDirection: direction,
            },
        },
        responsive: true,
        scales: {
            x: {
                grid: { color: theme.border },
                stacked: true,
                ticks: { color: theme.mutedForeground },
            },
            y: {
                beginAtZero: true,
                grid: { color: theme.border },
                stacked: true,
                ticks: {
                    color: theme.mutedForeground,
                    precision: 0,
                },
            },
        },
    };

    return (
        <div
            aria-label={t('Sub-Company activity chart')}
            className="hidden h-72 md:block"
            dir={direction}
            role="img"
        >
            <Bar data={data} options={options} />
        </div>
    );
}
