<?php

declare(strict_types=1);

use App\Actions\Employee\IdentityUpdateAction;
use App\Data\Employee\IdentityData;
use App\Enums\IdentityTypeEnum;
use App\Models\Employee\EmployeeIdentity;
use App\Models\Lookup\IdentityType;
use Carbon\CarbonImmutable;

it('updates an identity with authenticated user', function (): void {
    $identity = EmployeeIdentity::factory()->create();
    $data = IdentityData::from(EmployeeIdentity::factory()->make());
    $updatedIdentity = resolve(IdentityUpdateAction::class)->handle($identity, $data);

    expect($updatedIdentity)->toBeInstanceOf(EmployeeIdentity::class);
    $this->assertDatabaseHas('employee_identities', $updatedIdentity->getAttributes());
});

it('enforces Iqama format and expiry rules when updating an identity', function (): void {
    IdentityType::factory()->create(['id' => IdentityTypeEnum::IQAMA->value]);
    $identity = EmployeeIdentity::factory()->create([
        'identity_type_id' => IdentityTypeEnum::IQAMA->value,
    ]);
    $data = IdentityData::from(EmployeeIdentity::factory()->make([
        'employee_id' => $identity->employee_id,
        'identity_type_id' => IdentityTypeEnum::IQAMA->value,
        'identity_number' => '123456789',
        'issue_date' => CarbonImmutable::parse('2020-01-01'),
        'expiry_date' => CarbonImmutable::today(),
    ]));

    expectValidationError(
        fn () => resolve(IdentityUpdateAction::class)->handle($identity, $data),
        ['identity_number', 'expiry_date'],
    );
});

it('fails to update when :dataset', function (array $overrides, array $fields): void {
    expectValidationError(
        fn () => resolve(IdentityUpdateAction::class)->handle(
            EmployeeIdentity::factory()->create(),
            IdentityData::from(EmployeeIdentity::factory()->make($overrides))
        ), $fields);
})->with('identity dataset');
