<?php

use DynamicContent\Tests\Fixtures\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function userInput(array $overrides = []): array
{
    return [
        'name' => 'Ana',
        'email' => 'ana@example.com',
        'is_admin' => false,
        ...$overrides,
    ];
}

test('only admins can reach the users section', function () {
    $other = User::factory()->create();

    $this->get(route('users.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create());

    $this->get(route('users.index'))->assertForbidden();
    $this->get(route('users.create'))->assertForbidden();
    $this->post(route('users.store'), userInput())->assertForbidden();
    $this->get(route('users.edit', $other))->assertForbidden();
    $this->put(route('users.update', $other), userInput())->assertForbidden();
    $this->delete(route('users.destroy', $other))->assertForbidden();
    $this->post(route('users.invite', $other))->assertForbidden();

    expect($other->fresh())->not->toBeNull()
        ->and(User::where('email', 'ana@example.com')->exists())->toBeFalse();
});

test('admins can list, search and sort users without exposing secrets', function () {
    $admin = User::factory()->admin()->create(['name' => 'Zed', 'email' => 'zed@example.com']);
    User::factory()->create(['name' => 'Ana', 'email' => 'first@example.com']);
    User::factory()->create(['name' => 'Bob', 'email' => 'second@example.com']);

    $this->actingAs($admin);

    $this->get(route('users.index'))->assertInertia(fn (Assert $page) => $page
        ->component('dynamic-content/users/Index')
        ->where('users.data.0.name', 'Ana')
        ->where('users.data.2.is_admin', true)
        ->missing('users.data.0.password')
        ->missing('users.data.0.two_factor_secret'));

    $this->get(route('users.index', ['search' => 'SECOND@']))->assertInertia(fn (Assert $page) => $page
        ->has('users.data', 1)
        ->where('users.data.0.name', 'Bob'));

    $this->get(route('users.index', ['sort' => 'name', 'direction' => 'desc']))
        ->assertInertia(fn (Assert $page) => $page->where('users.data.0.name', 'Zed'));

    $this->get(route('users.index', ['sort' => 'password']))->assertSessionHasErrors('sort');
});

test('admins can create users without a password', function () {
    Notification::fake();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('users.store'), userInput(['email' => 'Ana@Example.com']))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.edit', $user = User::where('email', 'ana@example.com')->sole()));

    expect($user->is_admin)->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertNothingSent();
});

test('user input is validated', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('users.store'), userInput([
            'name' => '',
            'email' => 'Taken@example.com',
        ]))
        ->assertSessionHasErrors(['name', 'email']);
});

test('admins can update a user but not their password or verification', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);
    $this->actingAs(User::factory()->admin()->create());

    $this->put(route('users.update', $user), userInput([
        'is_admin' => true, 'email_verified' => false, 'email_verified_at' => null,
        'password' => 'secret-password', 'password_confirmation' => 'secret-password',
    ]))->assertSessionHasNoErrors()->assertRedirect(route('users.index'));

    $user->refresh();

    expect($user->name)->toBe('Ana')
        ->and($user->is_admin)->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeTrue();

    // A new address has to be verified again.
    $this->put(route('users.update', $user), userInput(['email' => 'new@example.com', 'email_verified' => true]))
        ->assertSessionHasNoErrors();

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
});

test('admins cannot demote or delete themselves', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $this->put(route('users.update', $admin), userInput(['is_admin' => false]))
        ->assertSessionHasNoErrors();
    $this->delete(route('users.destroy', $admin))->assertForbidden();

    $admin->refresh();

    expect($admin->name)->toBe('Ana')
        ->and($admin->is_admin)->toBeTrue();
});

test('admins can delete other users', function () {
    $user = User::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('users.index'))
        ->delete(route('users.destroy', $user))
        ->assertRedirect(route('users.index'));

    expect($user->fresh())->toBeNull();
});

test('the only admin is recognised', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    expect($admin->isOnlyAdmin())->toBeTrue()
        ->and($user->isOnlyAdmin())->toBeFalse();

    User::factory()->admin()->create();

    expect($admin->isOnlyAdmin())->toBeFalse();
});

test('new users are not admins and cannot be mass assigned as one', function () {
    expect((new User)->is_admin)->toBeFalse()
        ->and((new User(['is_admin' => true]))->is_admin)->toBeFalse();
});

test('the app can decide who manages users', function () {
    Gate::define('manage-users', fn (User $user): bool => $user->name === 'Ana');

    $this->actingAs(User::factory()->create(['name' => 'Ana']))->get(route('users.index'))->assertOk();
    $this->actingAs(User::factory()->admin()->create(['name' => 'Bob']))->get(route('users.index'))->assertForbidden();
});

test('the command makes an existing user an admin', function () {
    $user = User::factory()->create();

    $this->artisan('users:admin', ['email' => $user->email])->assertSuccessful();
    $this->artisan('users:admin', ['email' => 'nobody@example.com'])->assertFailed();

    expect($user->fresh()->is_admin)->toBeTrue();
});

test('the migration makes the oldest user the first admin', function () {
    [$oldest, $newer] = User::factory()->count(2)->create();
    $migration = require __DIR__.'/../../database/migrations/2026_12_23_000000_add_is_admin_to_users_table.php';

    $migration->down();
    $migration->up();

    expect($oldest->fresh()->is_admin)->toBeTrue()
        ->and($newer->fresh()->is_admin)->toBeFalse();
});
