<?php

declare(strict_types=1);

use App\Enums\IdentityTypeEnum;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Http\Resources\HR\HREmployeeDirectoryResource;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Lookup\Gender;
use App\Models\Lookup\IdentityType;
use App\Models\Lookup\OrganizationalUnit;

test('HR directory resource exposes only the confirmed employee list fields', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
        'name_en' => 'Human Resources',
        'name_ar' => 'الموارد البشرية',
    ]);
    $gender = Gender::factory()->create([
        'name_en' => 'Female',
        'name_ar' => 'أنثى',
    ]);
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'employee_code' => 'HR-1001',
        'first_name_en' => 'Rana',
        'gender_id' => $gender->id,
        'image' => 'employees/private-image.png',
        'is_active' => true,
        'last_name_en' => 'Ali',
        'middle_name_en' => null,
        'third_name_en' => null,
    ]);
    $employee->user()->update(['email' => 'rana.ali@college.test']);
    $iqamaType = IdentityType::factory()->create([
        'id' => IdentityTypeEnum::IQAMA->value,
    ]);
    EmployeeIdentity::factory()->create([
        'employee_id' => $employee->id,
        'identity_number' => '2111111111',
        'identity_type_id' => $iqamaType->id,
    ]);
    $employee->load(['department', 'gender', 'iqama', 'user']);

    $resource = HREmployeeDirectoryResource::make($employee)->resolve();

    expect($resource)->toMatchArray([
        'id' => $employee->id,
        'employeeCode' => 'HR-1001',
        'name' => 'Rana Ali',
        'image' => 'employees/private-image.png',
        'gender' => [
            'id' => $gender->id,
            'name' => 'Female',
        ],
        'department' => [
            'id' => $department->id,
            'name' => 'Human Resources',
        ],
        'officialEmail' => 'rana.ali@college.test',
        'iqamaNumber' => '2111111111',
        'isActive' => true,
    ]);
});

test('HR directory resource returns null for missing optional directory relations', function (): void {
    $employee = Employee::factory()->create();
    $employee->setRelation('department', null);
    $employee->setRelation('gender', null);
    $employee->setRelation('user', null);

    $resource = HREmployeeDirectoryResource::make($employee)->resolve();

    expect($resource['department'])->toBeNull()
        ->and($resource['gender'])->toBeNull()
        ->and($resource['officialEmail'])->toBeNull();
});
