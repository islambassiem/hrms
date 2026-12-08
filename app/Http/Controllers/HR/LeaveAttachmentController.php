<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\Media\StreamAuthorizedMediaAction;
use App\Models\Leave\LeaveRequest;
use App\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class LeaveAttachmentController
{
    public function show(
        LeaveRequest $leave,
        Media $media,
        StreamAuthorizedMediaAction $streamMedia,
    ): StreamedResponse {
        throw_unless($this->belongsToLeave($media, $leave), NotFoundHttpException::class);

        return $streamMedia->download($media);
    }

    private function belongsToLeave(Media $media, LeaveRequest $leave): bool
    {
        return $media->model_type === $leave->getMorphClass()
            && (int) $media->model_id === $leave->getKey();
    }
}
