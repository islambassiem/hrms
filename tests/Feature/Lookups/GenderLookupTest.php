<?php

use App\Lookups\GenderLookup;
use App\Models\Lookup\Gender;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

it('returns genders from database when the cache is clear', function (): void {
    Gender::factory()->count(2)->create();
    $genders = Gender::query()->get();

    $queries = [];

    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $result = resolve(GenderLookup::class)->get();

    $genderQueries = collect($queries)
        ->filter(fn (string $sql): bool => str_contains(
            strtolower($sql),
            'genders'
        ));

    expect($result->modelKeys())->toEqual($genders->modelKeys())
        ->and($genderQueries)->toHaveCount(1);
});

it('returns genders from cache without querying database', function (): void {
    Gender::factory()->count(2)->create();

    $genders = Gender::query()->get();

    Cache::put('genders', $genders);

    $queries = [];

    DB::listen(function (QueryExecuted $query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $result = resolve(GenderLookup::class)->get();

    $genderQueries = collect($queries)
        ->filter(fn (string $sql): bool => str_contains(
            strtolower($sql),
            'genders'
        ));

    expect($result->modelKeys())->toEqual($genders->modelKeys())
        ->and($genderQueries)->toBeEmpty();
});

it('clears the genders cache when a gender is created', function (): void {
    resolve(GenderLookup::class)->get();

    Gender::factory()->create();

    expect(Cache::has('genders'))->toBeFalse();
});

it('clears the genders cache when a gender is updated', function (): void {
    resolve(GenderLookup::class)->get();
    $gender = Gender::factory()->create();
    $gender->update(['name_en' => 'Updated Gender']);

    expect(Cache::has('genders'))->toBeFalse();
});

it('clears the genders cache when a gender is deleted', function (): void {
    resolve(GenderLookup::class)->get();
    $gender = Gender::factory()->create();

    $gender->delete();

    expect(Cache::has('genders'))->toBeFalse();
});

it('refreshes the genders cache after a gender is created', function (): void {
    $gender = Gender::factory()->create();
    $lookup = resolve(GenderLookup::class);

    $firstResult = $lookup->get();

    $newGender = Gender::factory()->create();
    $secondResult = $lookup->get();

    expect($firstResult->contains('id', $gender->id))->toBeTrue();
    expect($secondResult->contains('id', $newGender->id))->toBeTrue()
        ->and($secondResult)->toHaveCount(2);
});
