<?php

declare(strict_types=1);

use App\Actions\HR\HREmployeeProfileUpdateAction;
use App\Data\HR\HREmployeeProfileUpdateData;
use App\Enums\OrganizationalUnitTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Lookup\OrganizationalUnit;

test('HR can update an employee profile with a historical joining date without changing active status', function (): void {
    $department = OrganizationalUnit::factory()->create([
        'type' => OrganizationalUnitTypeEnum::DEPARTMENT->value,
    ]);
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'is_active' => true,
        'joining_date' => '2020-01-15',
    ]);

    $updatedEmployee = resolve(HREmployeeProfileUpdateAction::class)->handle(
        $employee,
        profileUpdateData($employee, [
            'department_id' => $department->id,
            'first_name_en' => 'Updated',
            'joining_date' => '2020-01-15',
            'leaving_date' => '2026-01-15',
        ]),
    );

    expect($updatedEmployee->first_name_en)->toBe('Updated')
        ->and($updatedEmployee->joining_date?->toDateString())->toBe('2020-01-15')
        ->and($updatedEmployee->leaving_date?->toDateString())->toBe('2026-01-15')
        ->and($updatedEmployee->is_active)->toBe(1);
});

test('HR profile updates change the official user email and clear its verification timestamp', function (): void {
    $employee = Employee::factory()->create();
    $user = $employee->user()->firstOrFail();
    $user->forceFill(['email_verified_at' => now()])->save();

    resolve(HREmployeeProfileUpdateAction::class)->handle(
        $employee,
        profileUpdateData($employee, [
            'official_email' => 'official.updated@example.test',
        ]),
    );

    expect($user->refresh()->email)->toBe('official.updated@example.test')
        ->and($user->email_verified_at)->toBeNull();
});

test('HR profile updates reject a duplicate employee code without mutating the employee', function (): void {
    $employee = Employee::factory()->create();
    $existingEmployee = Employee::factory()->create();

    expectValidationError(
        fn (): Employee => resolve(HREmployeeProfileUpdateAction::class)->handle(
            $employee,
            profileUpdateData($employee, [
                'employee_code' => $existingEmployee->employee_code,
            ]),
        ),
        ['employee_code'],
    );

    expect($employee->refresh()->employee_code)->not->toBe($existingEmployee->employee_code);
});

/**
 * @param  array<string, mixed>  $overrides
 */
function profileUpdateData(Employee $employee, array $overrides = []): HREmployeeProfileUpdateData
{
    return HREmployeeProfileUpdateData::from([
        'head_id' => $employee->head_id,
        'employee_code' => $employee->employee_code,
        'first_name_ar' => $employee->first_name_ar,
        'middle_name_ar' => $employee->middle_name_ar,
        'third_name_ar' => $employee->third_name_ar,
        'last_name_ar' => $employee->last_name_ar,
        'first_name_en' => $employee->first_name_en,
        'middle_name_en' => $employee->middle_name_en,
        'third_name_en' => $employee->third_name_en,
        'last_name_en' => $employee->last_name_en,
        'gender_id' => $employee->gender_id,
        'nationality_id' => $employee->nationality_id,
        'category_id' => $employee->category_id,
        'department_id' => $employee->department_id,
        'marital_status_id' => $employee->marital_status_id,
        'religion_id' => $employee->religion_id,
        'special_need_id' => $employee->special_need_id,
        'place_of_birth_id' => $employee->place_of_birth_id,
        'email' => $employee->email,
        'official_email' => $employee->user()->firstOrFail()->email,
        'phone' => $employee->phone,
        'date_of_birth' => $employee->date_of_birth?->toDateString(),
        'joining_date' => $employee->joining_date?->toDateString(),
        'leaving_date' => $employee->leaving_date?->toDateString(),
        'home_telephone_number' => $employee->home_telephone_number,
        'home_country_identity' => $employee->home_country_identity,
        'blood_type' => $employee->blood_type,
        ...$overrides,
    ]);
}
