<?php

declare(strict_types=1);

use App\Enums\IdentityTypeEnum;
use App\Enums\PermissionEnum;
use App\Models\Employee\Employee;
use App\Models\Employee\EmployeeAddress;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Lookup\IdentityType;
use App\Models\User;
use App\Notifications\Employee\EmployeeRecordUpdatedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();
    Storage::fake('local');
});

test('guests and non-HR users cannot access Employee address or identity management', function (): void {
    $employee = Employee::factory()->create();

    $this->get(route('hr.employees.address.edit', $employee))
        ->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create())
        ->get(route('hr.employees.identities.index', $employee))
        ->assertForbidden();
});

test('HR can create and update the selected employee address', function (): void {
    $employee = Employee::factory()->create();

    $this->actingAs(hrAddressIdentityUser())
        ->get(route('hr.employees.address.edit', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/employees/address/edit', false)
            ->where('employee.id', $employee->id)
            ->where('address', null),
        );

    $this->actingAs(hrAddressIdentityUser())
        ->post(route('hr.employees.address.store', $employee), addressPayload())
        ->assertRedirect(route('hr.employees.address.edit', $employee))
        ->assertInertiaFlash('toast.message', __('Employee address stored successfully'));

    $address = EmployeeAddress::query()->where('employee_id', $employee->id)->sole();

    expect($address->short_address)->toBe('Riyadh HQ');

    $this->actingAs(hrAddressIdentityUser())
        ->put(route('hr.employees.address.update', $employee), addressPayload([
            'short_address' => 'Riyadh Campus',
            'city' => 'Riyadh',
        ]))
        ->assertRedirect(route('hr.employees.address.edit', $employee))
        ->assertInertiaFlash('toast.message', __('Employee address updated successfully'));

    expect($address->refresh()->short_address)->toBe('Riyadh Campus')
        ->and($address->city)->toBe('Riyadh');
});

test('HR cannot create a second address for the same employee', function (): void {
    $employee = Employee::factory()->create();
    EmployeeAddress::factory()->create(['employee_id' => $employee->id]);

    $this->actingAs(hrAddressIdentityUser())
        ->post(route('hr.employees.address.store', $employee), addressPayload())
        ->assertStatus(409);
});

test('HR Address and Identity requests derive employee ownership server-side', function (): void {
    $employee = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();
    createIdentityTypes();

    $this->actingAs(hrAddressIdentityUser())
        ->post(route('hr.employees.address.store', $employee), [
            ...addressPayload(),
            'employee_id' => $otherEmployee->id,
        ])
        ->assertSessionHasErrors('employee_id');

    $this->actingAs(hrAddressIdentityUser())
        ->post(route('hr.employees.identities.store', $employee), [
            ...identityPayload(),
            'employee_id' => $otherEmployee->id,
        ])
        ->assertSessionHasErrors('employee_id');
});

test('HR can create and update Iqama and Passport identities for the selected employee', function (): void {
    $employee = Employee::factory()->create();
    createIdentityTypes();
    Notification::fake();

    $this->actingAs(hrAddressIdentityUser())
        ->get(route('hr.employees.identities.create', $employee))
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('hr/employees/identities/create', false)
            ->where('employee.id', $employee->id)
            ->count('identityTypes', 2),
        );

    $this->actingAs(hrAddressIdentityUser())
        ->post(route('hr.employees.identities.store', $employee), identityPayload())
        ->assertRedirect(route('hr.employees.identities.index', $employee))
        ->assertInertiaFlash('toast.message', __('Employee identity stored successfully'));

    $iqama = EmployeeIdentity::query()
        ->where('employee_id', $employee->id)
        ->where('identity_type_id', IdentityTypeEnum::IQAMA->value)
        ->sole();

    expect($iqama->identity_number)->toBe('1234567890')
        ->and($iqama->expiry_date?->toDateString())->toBe(CarbonImmutable::tomorrow()->toDateString());

    $this->actingAs(hrAddressIdentityUser())
        ->put(route('hr.employees.identities.update', [
            'employee' => $employee,
            'identity' => $iqama,
        ]), identityPayload([
            'identity_number' => '0987654321',
            'place_of_issue' => 'Jeddah',
        ], false))
        ->assertRedirect(route('hr.employees.identities.edit', [
            'employee' => $employee,
            'identity' => $iqama,
        ]))
        ->assertInertiaFlash('toast.message', __('Employee identity updated successfully'));

    expect($iqama->refresh()->identity_number)->toBe('0987654321')
        ->and($iqama->place_of_issue)->toBe('Jeddah');

    Notification::assertSentTo(
        $employee->user()->firstOrFail(),
        EmployeeRecordUpdatedNotification::class,
    );
});

test('HR and the identity owner can stream a managed identity attachment', function (): void {
    $employee = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();
    createIdentityTypes();
    $identity = EmployeeIdentity::factory()->create([
        'employee_id' => $employee->id,
        'identity_type_id' => IdentityTypeEnum::IQAMA->value,
    ]);
    $hrUser = hrAddressIdentityUser();
    Notification::fake();

    $this->actingAs($hrUser)
        ->post(route('hr.employees.identities.attachments.store', [
            'employee' => $employee,
            'identity' => $identity,
        ]), [
            'attachments' => [
                UploadedFile::fake()->create(
                    'iqama-copy.pdf',
                    128,
                    'application/pdf',
                ),
            ],
        ])
        ->assertRedirectBack()
        ->assertInertiaFlash('toast.message', __('Attachment uploaded successfully'));

    $media = $identity->fresh()->getMedia()->sole();

    $response = $this->actingAs($hrUser)
        ->get(route('hr.employees.identities.attachments.show', [
            'employee' => $employee,
            'identity' => $identity,
            'media' => $media,
        ]))
        ->assertOk();

    expect($response->headers->get('content-disposition'))->toStartWith('inline');

    $this->actingAs($employee->user()->firstOrFail())
        ->get(route('identities.attachments.show', [
            'identity' => $identity,
            'media' => $media,
        ]))
        ->assertOk();

    $this->actingAs($otherEmployee->user()->firstOrFail())
        ->get(route('identities.attachments.show', [
            'identity' => $identity,
            'media' => $media,
        ]))
        ->assertNotFound();

    Notification::assertSentTo(
        $employee->user()->firstOrFail(),
        EmployeeRecordUpdatedNotification::class,
    );
});

test('HR Identity routes reject invalid Iqama data and identities from another employee', function (): void {
    $employee = Employee::factory()->create();
    $otherEmployee = Employee::factory()->create();
    createIdentityTypes();
    $otherIdentity = EmployeeIdentity::factory()->create([
        'employee_id' => $otherEmployee->id,
        'identity_type_id' => IdentityTypeEnum::IQAMA->value,
    ]);

    $this->actingAs(hrAddressIdentityUser())
        ->post(route('hr.employees.identities.store', $employee), identityPayload([
            'identity_number' => '123',
            'expiry_date' => CarbonImmutable::today()->toDateString(),
        ]))
        ->assertSessionHasErrors(['identity_number', 'expiry_date']);

    $this->actingAs(hrAddressIdentityUser())
        ->get(route('hr.employees.identities.edit', [
            'employee' => $employee,
            'identity' => $otherIdentity,
        ]))
        ->assertNotFound();

    $identity = EmployeeIdentity::factory()->create([
        'employee_id' => $employee->id,
        'identity_type_id' => IdentityTypeEnum::IQAMA->value,
    ]);

    $this->actingAs(hrAddressIdentityUser())
        ->put(route('hr.employees.identities.update', [
            'employee' => $employee,
            'identity' => $identity,
        ]), [
            ...identityPayload([], false),
            'identity_type_id' => IdentityTypeEnum::PASSPORT->value,
        ])
        ->assertSessionHasErrors('identity_type_id');

    expect($identity->refresh()->identity_type_id)
        ->toBe(IdentityTypeEnum::IQAMA->value);
});

/** @param array<string, string|null> $overrides */
function addressPayload(array $overrides = []): array
{
    return [
        'short_address' => 'Riyadh HQ',
        'building_number' => '12',
        'street' => 'King Fahd Road',
        'secondary_number' => null,
        'district' => 'Al Olaya',
        'postal_code' => '12211',
        'city' => 'Riyadh',
        ...$overrides,
    ];
}

/** @param array<string, string|int|null> $overrides */
function identityPayload(array $overrides = [], bool $includeType = true): array
{
    return [
        ...($includeType ? ['identity_type_id' => IdentityTypeEnum::IQAMA->value] : []),
        'identity_number' => '1234567890',
        'place_of_issue' => 'Riyadh',
        'issue_date' => CarbonImmutable::yesterday()->toDateString(),
        'expiry_date' => CarbonImmutable::tomorrow()->toDateString(),
        ...$overrides,
    ];
}

function createIdentityTypes(): void
{
    IdentityType::factory()->create([
        'id' => IdentityTypeEnum::IQAMA->value,
        'name_en' => 'Iqama',
        'name_ar' => 'الإقامة',
    ]);
    IdentityType::factory()->create([
        'id' => IdentityTypeEnum::PASSPORT->value,
        'name_en' => 'Passport',
        'name_ar' => 'جواز السفر',
    ]);
}

function hrAddressIdentityUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(
        Permission::findOrCreate(PermissionEnum::HR_PAGE->value, 'web'),
    );

    return $user;
}
