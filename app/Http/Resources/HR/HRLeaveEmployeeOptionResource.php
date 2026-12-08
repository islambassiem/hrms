<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Models\Employee\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Employee
 */
final class HRLeaveEmployeeOptionResource extends JsonResource
{
    /** @return array{id: int, name: string, employeeCode: string} */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => Str::squish($this->name),
            'employeeCode' => $this->employee_code,
        ];
    }
}
