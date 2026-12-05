import type { ComponentProps, ReactNode } from 'react';

import { cn } from '@/lib/utils';

type AppPageProps = ComponentProps<'div'> & {
    children: ReactNode;
};

export function AppPage({ children, className, ...props }: AppPageProps) {
    return (
        <div className="bg-background w-full">
            <div
                {...props}
                className={cn(
                    'mx-auto flex w-full max-w-360 flex-col gap-6 p-4 sm:p-6',
                    className,
                )}
            >
                {children}
            </div>
        </div>
    );
}
