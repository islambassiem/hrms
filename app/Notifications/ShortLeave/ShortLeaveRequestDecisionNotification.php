<?php

declare(strict_types=1);

namespace App\Notifications\ShortLeave;

use App\Enums\WorkflowActionEnum;
use App\Models\ShortLeave\ShortLeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class ShortLeaveRequestDecisionNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly ShortLeaveRequest $shortLeaveRequest,
        private readonly WorkflowActionEnum $action,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->line($this->message());
    }

    /** @return array{short_leave_request_id: int, action: string, message: string, title: string} */
    public function toArray(object $notifiable): array
    {
        return [
            'short_leave_request_id' => $this->shortLeaveRequest->id,
            'action' => $this->action->value,
            'title' => $this->title(),
            'message' => $this->message(),
        ];
    }

    private function title(): string
    {
        return $this->action === WorkflowActionEnum::APPROVED
            ? __('Short Leave request approved')
            : __('Short Leave request rejected');
    }

    private function message(): string
    {
        return $this->action === WorkflowActionEnum::APPROVED
            ? __('A workflow step for your Short Leave request has been approved.')
            : __('Your Short Leave request has been rejected.');
    }
}
