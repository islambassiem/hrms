<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\AttachMediaAction;
use App\Actions\DeleteMediaAction;
use App\Actions\HR\HREmployeeNotificationAction;
use App\Actions\Media\StreamAuthorizedMediaAction;
use App\Http\Requests\HR\HREmployeeIdentityAttachmentRequest;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use UnexpectedValueException;

final class EmployeeIdentityAttachmentController
{
    public function store(
        HREmployeeIdentityAttachmentRequest $request,
        Employee $employee,
        EmployeeIdentity $identity,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $identity = $this->identityFor($employee, $identity);
        $attachments = $request->file('attachments');

        throw_unless(
            is_array($attachments),
            UnexpectedValueException::class,
            'Identity attachments must be uploaded as an array.',
        );

        /** @var array<int, UploadedFile> $attachments */
        resolve(AttachMediaAction::class)->handle($identity, $attachments);
        $employeeNotification->handle($employee);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Attachment uploaded successfully'),
        ]);

        return back();
    }

    public function destroy(
        Employee $employee,
        EmployeeIdentity $identity,
        Media $media,
        HREmployeeNotificationAction $employeeNotification,
    ): RedirectResponse {
        $identity = $this->identityFor($employee, $identity);

        throw_unless($this->belongsToIdentity($media, $identity), NotFoundHttpException::class);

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
        EmployeeIdentity $identity,
        Media $media,
        StreamAuthorizedMediaAction $streamMedia,
    ): StreamedResponse {
        $identity = $this->identityFor($employee, $identity);

        throw_unless($this->belongsToIdentity($media, $identity), NotFoundHttpException::class);

        return $streamMedia->handle($media);
    }

    private function identityFor(
        Employee $employee,
        EmployeeIdentity $identity,
    ): EmployeeIdentity {
        abort_unless($identity->employee_id === $employee->id, 404);

        return $identity;
    }

    private function belongsToIdentity(Media $media, EmployeeIdentity $identity): bool
    {
        return $media->model_type === $identity->getMorphClass()
            && (int) $media->model_id === $identity->getKey();
    }
}
