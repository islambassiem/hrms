import { useForm } from '@inertiajs/react';
import { useTranslation } from 'react-i18next';

import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { decision as shortLeaveDecisionRoute } from '@/routes/head/short-leaves';

export type DepartmentHeadShortLeaveDecision = {
    shortLeaveId: number;
    action: 'approved' | 'rejected';
};

type DepartmentHeadShortLeaveDecisionDialogProps = {
    decision: DepartmentHeadShortLeaveDecision;
    onClose: () => void;
};

export function DepartmentHeadShortLeaveDecisionDialog({
    decision,
    onClose,
}: DepartmentHeadShortLeaveDecisionDialogProps) {
    const { i18n, t } = useTranslation();
    const form = useForm<{
        action: 'approved' | 'rejected';
        comment: string;
    }>({
        action: decision.action,
        comment: '',
    });

    const close = () => {
        if (form.processing) {
            return;
        }

        form.reset();
        onClose();
    };

    const submitDecision = () => {
        form.patch(shortLeaveDecisionRoute(decision.shortLeaveId).url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                onClose();
            },
        });
    };

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) {
                    close();
                }
            }}
        >
            <DialogContent dir={i18n.dir()}>
                <DialogHeader>
                    <DialogTitle>
                        {decision.action === 'approved'
                            ? t('Approve Short Leave request')
                            : t('Reject Short Leave request')}
                    </DialogTitle>
                    <DialogDescription>
                        {t(
                            'This updates only the next eligible workflow step. A rejection ends the remaining approval process.',
                        )}
                    </DialogDescription>
                </DialogHeader>
                <div className="space-y-2">
                    <Label htmlFor="head-short-leave-decision-comment">
                        {t('Optional comment')}
                    </Label>
                    <textarea
                        id="head-short-leave-decision-comment"
                        className="border-input focus-visible:border-ring focus-visible:ring-ring/50 min-h-24 w-full rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50"
                        value={form.data.comment}
                        onChange={(event) =>
                            form.setData('comment', event.target.value)
                        }
                        maxLength={5000}
                        aria-invalid={Boolean(form.errors.comment)}
                    />
                    {form.errors.comment ? (
                        <p className="text-destructive text-sm">
                            {form.errors.comment}
                        </p>
                    ) : null}
                </div>
                {form.errors.action ? (
                    <p className="text-destructive text-sm">
                        {form.errors.action}
                    </p>
                ) : null}
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={close}
                        disabled={form.processing}
                    >
                        {t('Cancel')}
                    </Button>
                    <Button
                        type="button"
                        variant={
                            decision.action === 'approved'
                                ? 'default'
                                : 'destructive'
                        }
                        onClick={submitDecision}
                        disabled={form.processing}
                    >
                        {decision.action === 'approved'
                            ? t('Approve')
                            : t('Reject')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
