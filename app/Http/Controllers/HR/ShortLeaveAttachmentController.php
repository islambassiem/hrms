<?php

declare(strict_types=1);

namespace App\Http\Controllers\HR;

use App\Actions\Media\StreamAuthorizedMediaAction;
use App\Models\Media;
use App\Models\ShortLeave\ShortLeaveRequest;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ShortLeaveAttachmentController
{
    public function show(
        ShortLeaveRequest $shortLeave,
        Media $media,
        StreamAuthorizedMediaAction $streamMedia,
    ): StreamedResponse {
        throw_unless($this->belongsToShortLeave($media, $shortLeave), NotFoundHttpException::class);

        return $streamMedia->download($media);
    }

    private function belongsToShortLeave(Media $media, ShortLeaveRequest $shortLeave): bool
    {
        return $media->model_type === $shortLeave->getMorphClass()
            && (int) $media->model_id === $shortLeave->getKey();
    }
}
