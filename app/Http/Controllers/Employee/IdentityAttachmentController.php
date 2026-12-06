<?php

declare(strict_types=1);

namespace App\Http\Controllers\Employee;

use App\Actions\Media\StreamAuthorizedMediaAction;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Media;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class IdentityAttachmentController
{
    public function show(
        EmployeeIdentity $identity,
        Media $media,
        StreamAuthorizedMediaAction $streamMedia,
    ): StreamedResponse {
        $user = auth()->user();

        abort_unless(
            $user instanceof User
                && $user->employee?->id === $identity->employee_id
                && $this->belongsToIdentity($media, $identity),
            404,
        );

        return $streamMedia->handle($media);
    }

    private function belongsToIdentity(Media $media, EmployeeIdentity $identity): bool
    {
        return $media->model_type === $identity->getMorphClass()
            && (int) $media->model_id === $identity->getKey();
    }
}
