<?php

declare(strict_types=1);

namespace App\Notifications\Employee;

use App\Models\Employee\Employee;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class EmployeeRecordUpdatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Employee $employee) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Employee record updated'))
            ->line(__('Your employee record has been updated by Human Resources.'));
    }

    /** @return array{employee_id: int, message: string, title: string} */
    public function toArray(object $notifiable): array
    {
        return [
            'employee_id' => $this->employee->id,
            'title' => __('Employee record updated'),
            'message' => __('Your employee record has been updated by Human Resources.'),
        ];
    }
}
