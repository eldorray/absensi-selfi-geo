<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * A user with the given role slug ("admin" is the only admin role), optionally
 * placed in an office. Shared by the late-notification and reprimand tests.
 */
function staffUser(string $roleSlug, ?App\Models\Office $office = null, array $attributes = []): App\Models\User
{
    $role = App\Models\Role::firstOrCreate(
        ['slug' => $roleSlug],
        ['name' => ucwords(str_replace('-', ' ', $roleSlug)), 'is_admin' => $roleSlug === 'admin'],
    );

    return App\Models\User::factory()->create(['role_id' => $role->id, 'office_id' => $office?->id, ...$attributes]);
}

function staffOffice(string $name): App\Models\Office
{
    return App\Models\Office::create(['name' => $name, 'latitude' => -6.2, 'longitude' => 106.8, 'radius_meters' => 100]);
}
