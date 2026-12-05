<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use UnexpectedValueException;

/**
 * @mixin Model
 */
final class HREmployeeOnboardingOptionResource extends JsonResource
{
    /** @return array{id: int, name: string} */
    public function toArray(Request $request): array
    {
        $attribute = app()->getLocale() === 'ar' ? 'name_ar' : 'name_en';
        $attributes = $this->getAttributes();
        $name = $attributes[$attribute] ?? null;

        if (! is_string($name)) {
            throw new UnexpectedValueException('The onboarding option must have a localized name.');
        }

        $id = $this->getKey();

        if (is_string($id) && ctype_digit($id)) {
            $id = (int) $id;
        }

        if (! is_int($id)) {
            throw new UnexpectedValueException('The onboarding option must have an integer identifier.');
        }

        return [
            'id' => $id,
            'name' => $name,
        ];
    }
}
