<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\AttachMediaAction;
use App\Actions\DeleteMediaAction;
use App\Actions\HR\HREmployeeNotificationAction;
use App\Actions\Media\StreamAuthorizedMediaAction;
use App\Http\Requests\HR\HREmployeeQualificationAttachmentRequest;
use App\Models\Employee\Employee;
use App\Models\Media;
use App\Models\Qualifications\Qualification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use UnexpectedValueException;

final class EmployeeQualificationAttachmentController
{
    public function store(
        HREmployeeQualificationAttachmentRequest $request,
        Employee $employee,
        Qualification $qualification,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $qualification = $this->qualificationFor($employee, $qualification);
        $attachments = $request->file('attachments');

        throw_unless(
            is_array($attachments),
            UnexpectedValueException::class,
            'Qualification attachments must be uploaded as an array.',
        );

        /** @var array<int, UploadedFile> $attachments */
        resolve(AttachMediaAction::class)->handle($qualification, $attachments);
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Attachment uploaded successfully'),
        ]);

        return back();
    }

    public function destroy(
        Employee $employee,
        Qualification $qualification,
        Media $media,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $qualification = $this->qualificationFor($employee, $qualification);

        throw_unless($this->belongsToQualification($media, $qualification), NotFoundHttpException::class);

        resolve(DeleteMediaAction::class)->handle($media);
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Attachment deleted successfully'),
        ]);

        return back();
    }

    public function show(
        Employee $employee,
        Qualification $qualification,
        Media $media,
        StreamAuthorizedMediaAction $streamMedia,
    ): StreamedResponse {
        $qualification = $this->qualificationFor($employee, $qualification);

        throw_unless($this->belongsToQualification($media, $qualification), NotFoundHttpException::class);

        return $streamMedia->handle($media);
    }

    private function qualificationFor(
        Employee $employee,
        Qualification $qualification,
    ): Qualification {
        abort_unless($qualification->employee_id === $employee->id, 404);

        return $qualification;
    }

    private function belongsToQualification(
        Media $media,
        Qualification $qualification,
    ): bool {
        return $media->model_type === $qualification->getMorphClass()
            && (int) $media->model_id === $qualification->getKey();
    }
}
