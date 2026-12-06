<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Models\Employee\EmployeeIdentity;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * @mixin EmployeeIdentity
 */
final class HREmployeeIdentityResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     identityTypeId: int,
     *     identityTypeName: string|null,
     *     identityNumber: string,
     *     placeOfIssue: string|null,
     *     issueDate: string|null,
     *     expiryDate: string|null,
     *     attachments: list<array{id: int, mime_type: string|null, name: string, size_bytes: int}>
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'identityTypeId' => $this->identity_type_id,
            'identityTypeName' => $this->type?->name,
            'identityNumber' => $this->identity_number,
            'placeOfIssue' => $this->place_of_issue,
            'issueDate' => $this->dateString($this->issue_date),
            'expiryDate' => $this->dateString($this->expiry_date),
            'attachments' => array_values(
                $this->getMedia()
                    ->map(
                        fn (Media $media): array => HREmployeeIdentityAttachmentResource::make($media)
                            ->toArray($request),
                    )
                    ->all(),
            ),
        ];
    }

    private function dateString(DateTimeInterface|string|null $date): ?string
    {
        if ($date === null) {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return CarbonImmutable::parse($date)->toDateString();
    }
}
