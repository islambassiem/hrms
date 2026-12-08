<?php

declare(strict_types=1);

use App\Actions\Employee\EmployeeOnboardingCreateAction;
use App\Data\Employee\EmployeeOnboardingAddressData;
use App\Data\Employee\EmployeeOnboardingData;
use App\Data\Employee\EmployeeOnboardingIdentityData;
use App\Data\Employee\EmployeeOnboardingProfileData;
use App\Data\Employee\EmployeeOnboardingQualificationData;
use App\Data\Employee\EmployeeOnboardingRankData;
use App\Enums\EmployeeRankTypeEnum;
use App\Enums\IdentityTypeEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Employee\EmployeeJobTitle;
use App\Models\Employee\EmployeeOrganization;
use App\Models\Employee\EmployeeRank;
use App\Models\Leave\EmployeeLeavePolicy;
use App\Models\Leave\LeavePolicy;
use App\Models\Lookup\AcademicRank;
use App\Models\Lookup\IdentityType;
use App\Models\Lookup\JobTitle;
use App\Models\Lookup\Speciality;
use App\Models\Organization\Organization;
use App\Models\Qualifications\Qualification;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;

it('creates the required employee onboarding records in one transaction', function (): void {
    $data = employeeOnboardingData();

    $employee = resolve(EmployeeOnboardingCreateAction::class)->handle($data);

    $employee->load('user');

    expect($employee)
        ->toBeInstanceOf(Employee::class)
        ->is_active->toBeTruthy()
        ->joining_date->toDateString()->toBe($data->employee->joining_date->toDateString())
        ->user->email->toBe($data->employee->email)
        ->user->getRoleNames()->toHaveCount(0);
    expect(Hash::check($data->identity->identity_number, $employee->user->password))->toBeTrue();

    $this->assertDatabaseHas('employee_identities', [
        'employee_id' => $employee->id,
        'identity_type_id' => $data->identity->type->value,
        'identity_number' => $data->identity->identity_number,
    ]);
    $this->assertDatabaseHas('employee_job_titles', [
        'employee_id' => $employee->id,
        'job_title_id' => $data->job_title_id,
        'end_date' => null,
    ]);
    $this->assertDatabaseHas('employee_organizations', [
        'employee_id' => $employee->id,
        'organization_id' => $data->organization_id,
        'end_date' => null,
    ]);
    $this->assertDatabaseHas('leave_employee_policies', [
        'employee_id' => $employee->id,
        'leave_policy_id' => $data->leave_policy_id,
        'end_date' => null,
    ]);
    expect(EmployeeJobTitle::query()->where('employee_id', $employee->id)->sole()->start_date->toDateString())
        ->toBe($data->employee->joining_date->toDateString());
    expect(EmployeeOrganization::query()->where('employee_id', $employee->id)->sole()->start_date->toDateString())
        ->toBe($data->employee->joining_date->toDateString());
    expect(EmployeeLeavePolicy::query()->where('employee_id', $employee->id)->sole()->start_date->toDateString())
        ->toBe($data->employee->joining_date->toDateString());
    $this->assertDatabaseMissing('leave_balances', ['employee_id' => $employee->id]);
    $this->assertDatabaseMissing('leave_employee_sick_cycles', ['employee_id' => $employee->id]);
});

it('allows a national identity as the primary onboarding identity', function (): void {
    $data = employeeOnboardingData(identityType: IdentityTypeEnum::NATIONAL_IDENTITY);

    $employee = resolve(EmployeeOnboardingCreateAction::class)->handle($data);

    $this->assertDatabaseHas('employee_identities', [
        'employee_id' => $employee->id,
        'identity_type_id' => IdentityTypeEnum::NATIONAL_IDENTITY->value,
    ]);
});

it('rejects a passport as the primary onboarding identity', function (): void {
    $data = employeeOnboardingData(identityType: IdentityTypeEnum::PASSPORT);

    expectValidationError(
        fn () => resolve(EmployeeOnboardingCreateAction::class)->handle($data),
        ['identity.type'],
    );
});

it('enforces the confirmed required-name and Iqama rules before creating records', function (): void {
    $data = employeeOnboardingData();
    $data->employee->first_name_ar = 'أ';
    $data->employee->last_name_ar = 'ب';
    $data->employee->first_name_en = 'A';
    $data->employee->last_name_en = 'B';
    $data->identity->identity_number = '123456789';
    $data->identity->expiry_date = CarbonImmutable::today();

    $userCount = User::query()->count();
    $employeeCount = Employee::query()->count();

    expectValidationError(
        fn () => resolve(EmployeeOnboardingCreateAction::class)->handle($data),
        [
            'employee.first_name_ar',
            'employee.last_name_ar',
            'employee.first_name_en',
            'employee.last_name_en',
            'identity.identity_number',
            'identity.expiry_date',
        ],
    );

    expect(User::query()->count())->toBe($userCount);
    expect(Employee::query()->count())->toBe($employeeCount);
});

it('creates optional passport address and initial rank records', function (): void {
    IdentityType::factory()->create(['id' => IdentityTypeEnum::PASSPORT->value]);
    $academicRank = AcademicRank::factory()->create();
    $data = employeeOnboardingData(
        address: new EmployeeOnboardingAddressData(
            short_address: fake()->unique()->address(),
            city: fake()->city(),
        ),
        passport: new EmployeeOnboardingIdentityData(
            type: IdentityTypeEnum::PASSPORT,
            identity_number: fake()->unique()->numerify('##########'),
            expiry_date: CarbonImmutable::parse('2031-01-01'),
            issue_date: CarbonImmutable::parse('2021-01-01'),
        ),
        rank: new EmployeeOnboardingRankData(
            type: EmployeeRankTypeEnum::ACADEMIC,
            academic_rank_id: $academicRank->id,
        ),
    );

    $employee = resolve(EmployeeOnboardingCreateAction::class)->handle($data);

    expect(EmployeeIdentity::query()->where('employee_id', $employee->id)->count())->toBe(2);
    $this->assertDatabaseHas('employee_identities', [
        'employee_id' => $employee->id,
        'identity_type_id' => IdentityTypeEnum::PASSPORT->value,
        'identity_number' => $data->passport->identity_number,
    ]);
    $this->assertDatabaseHas('employee_addresses', [
        'employee_id' => $employee->id,
        'short_address' => $data->address->short_address,
    ]);
    $this->assertDatabaseHas('employee_ranks', [
        'employee_id' => $employee->id,
        'type' => EmployeeRankTypeEnum::ACADEMIC->value,
        'academic_rank_id' => $academicRank->id,
        'administrative_rank_id' => null,
        'end_date' => null,
    ]);
    expect(EmployeeRank::query()->where('employee_id', $employee->id)->sole()->start_date->toDateString())
        ->toBe($data->employee->joining_date->toDateString());
});

it('rejects a non-passport optional passport record', function (): void {
    $data = employeeOnboardingData(
        passport: new EmployeeOnboardingIdentityData(
            type: IdentityTypeEnum::IQAMA,
            identity_number: fake()->unique()->numerify('##########'),
            expiry_date: CarbonImmutable::parse('2031-01-01'),
        ),
    );

    expectValidationError(
        fn () => resolve(EmployeeOnboardingCreateAction::class)->handle($data),
        ['passport.type'],
    );
});

it('creates optional qualification metadata for the new employee', function (): void {
    $qualifications = [
        new EmployeeOnboardingQualificationData(
            major_id: Speciality::factory()->create()->id,
            institution_name: fake()->company(),
            is_last_qualification: true,
        ),
        new EmployeeOnboardingQualificationData(
            major_id: Speciality::factory()->create()->id,
            institution_name: fake()->company(),
        ),
    ];
    $data = employeeOnboardingData(qualifications: $qualifications);

    $employee = resolve(EmployeeOnboardingCreateAction::class)->handle($data);

    expect(Qualification::query()->where('employee_id', $employee->id)->count())->toBe(2);
    $this->assertDatabaseHas('qualifications', [
        'employee_id' => $employee->id,
        'major_id' => $qualifications[0]->major_id,
        'is_last_qualification' => true,
    ]);
});

it('rejects invalid qualification metadata before creating onboarding records', function (): void {
    $data = employeeOnboardingData(qualifications: [
        new EmployeeOnboardingQualificationData(major_id: 999),
    ]);
    $userCount = User::query()->count();
    $employeeCount = Employee::query()->count();

    expectValidationError(
        fn () => resolve(EmployeeOnboardingCreateAction::class)->handle($data),
        ['qualifications.0.major_id'],
    );

    expect(User::query()->count())->toBe($userCount);
    expect(Employee::query()->count())->toBe($employeeCount);
});

it('rolls back the generated user when a delegated employee write fails', function (): void {
    $existingEmployee = Employee::factory()->create();
    $data = employeeOnboardingData(email: $existingEmployee->email);
    $userCount = User::query()->count();
    $employeeCount = Employee::query()->count();

    expectValidationError(
        fn () => resolve(EmployeeOnboardingCreateAction::class)->handle($data),
        ['employee.email'],
    );

    expect(User::query()->count())->toBe($userCount);
    expect(Employee::query()->count())->toBe($employeeCount);
});

/**
 * @param  list<EmployeeOnboardingQualificationData>  $qualifications
 */
function employeeOnboardingData(
    IdentityTypeEnum $identityType = IdentityTypeEnum::IQAMA,
    ?string $email = null,
    ?EmployeeOnboardingAddressData $address = null,
    ?EmployeeOnboardingIdentityData $passport = null,
    ?EmployeeOnboardingRankData $rank = null,
    array $qualifications = [],
): EmployeeOnboardingData {
    $source = Employee::factory()->create();

    if (in_array($identityType, [IdentityTypeEnum::IQAMA, IdentityTypeEnum::NATIONAL_IDENTITY], true)) {
        IdentityType::factory()->create(['id' => $identityType->value]);
    }

    return new EmployeeOnboardingData(
        employee: new EmployeeOnboardingProfileData(
            employee_code: fake()->unique()->regexify('50[01][0-9]{3}'),
            first_name_ar: $source->first_name_ar,
            last_name_ar: $source->last_name_ar,
            first_name_en: $source->first_name_en,
            last_name_en: $source->last_name_en,
            gender_id: $source->gender_id,
            nationality_id: $source->nationality_id,
            category_id: $source->category_id,
            department_id: $source->department_id,
            email: $email ?? fake()->unique()->safeEmail(),
            date_of_birth: CarbonImmutable::parse('1990-01-01'),
            joining_date: CarbonImmutable::parse('2020-09-01'),
            middle_name_ar: $source->middle_name_ar,
            third_name_ar: $source->third_name_ar,
            middle_name_en: $source->middle_name_en,
            third_name_en: $source->third_name_en,
            marital_status_id: $source->marital_status_id,
            religion_id: $source->religion_id,
            special_need_id: $source->special_need_id,
            place_of_birth_id: $source->place_of_birth_id,
            phone: $source->phone,
            home_telephone_number: $source->home_telephone_number,
            home_country_identity: $source->home_country_identity,
            blood_type: $source->blood_type,
        ),
        identity: new EmployeeOnboardingIdentityData(
            type: $identityType,
            identity_number: fake()->unique()->numerify('##########'),
            expiry_date: CarbonImmutable::parse('2030-01-01'),
            issue_date: CarbonImmutable::parse('2020-01-01'),
        ),
        job_title_id: JobTitle::factory()->create()->id,
        organization_id: Organization::factory()->create()->id,
        leave_policy_id: LeavePolicy::factory()->create()->id,
        address: $address,
        passport: $passport,
        rank: $rank,
        qualifications: $qualifications,
    );
}
