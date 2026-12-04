<?php

declare(strict_types=1);

namespace App\Http\Resources\HR;

use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Lookup\Gender;
use App\Models\Lookup\OrganizationalUnit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Employee
 */
final class HREmployeeDirectoryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var OrganizationalUnit|null $department */
        $department = $this->department;

        /** @var Gender|null $gender */
        $gender = $this->gender;

        /** @var EmployeeIdentity|null $iqama */
        $iqama = $this->relationLoaded('iqama')
            ? $this->iqama
            : null;

        return [
            'id' => $this->id,
            'employeeCode' => $this->employee_code,
            'name' => Str::squish($this->name),
            'image' => $this->image,
            'gender' => $gender instanceof Gender ? [
                'id' => $gender->id,
                'name' => $gender->name,
            ] : null,
            'department' => $department instanceof OrganizationalUnit ? [
                'id' => $department->id,
                'name' => $department->name,
            ] : null,
            'officialEmail' => $this->user?->email,
            'iqamaNumber' => $iqama instanceof EmployeeIdentity
                ? $iqama->identity_number
                : null,
            'isActive' => $this->is_active,
        ];
    }
}
