<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Models\Employee\EmployeeAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin EmployeeAddress
 */
final class HREmployeeAddressResource extends JsonResource
{
    /**
     * @return array{
     *     id: int,
     *     shortAddress: string,
     *     buildingNumber: string|null,
     *     street: string|null,
     *     secondaryNumber: string|null,
     *     district: string|null,
     *     postalCode: string|null,
     *     city: string|null
     * }
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shortAddress' => $this->short_address,
            'buildingNumber' => $this->building_number,
            'street' => $this->street,
            'secondaryNumber' => $this->secondary_number,
            'district' => $this->district,
            'postalCode' => $this->postal_code,
            'city' => $this->city,
        ];
    }
}
