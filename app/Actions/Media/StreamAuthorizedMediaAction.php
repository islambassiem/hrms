<?php

declare(strict_types=1);

namespace App\Actions\Media;

use App\Models\Media;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StreamAuthorizedMediaAction
{
    public function handle(Media $media): StreamedResponse
    {
        return $this->stream($media, 'inline');
    }

    public function download(Media $media): StreamedResponse
    {
        return $this->stream($media, 'attachment');
    }

    private function stream(Media $media, string $disposition): StreamedResponse
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($media->disk);
        $path = $media->getPathRelativeToRoot();

        abort_unless($disk->exists($path), 404);

        return $disk->response(
            $path,
            $media->file_name,
            ['Content-Type' => $media->mime_type ?? 'application/octet-stream'],
            $disposition,
        );
    }
}
