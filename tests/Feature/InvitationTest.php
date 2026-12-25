<?php

use DynamicContent\Notifications\UserInvitation;
use DynamicContent\Tests\Fixtures\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

function newPassword(string $password = 'secret-password'): array
{
    return ['password' => $password, 'password_confirmation' => $password];
}

function assertInvitationInvalid(string $url): void
{
    test()->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('auth/AcceptInvitation')
        ->where('action', null)
        ->where('email', null));
}

test('an invited user can set a password', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('users.edit', $user))
        ->post(route('users.invite', $user))
        ->assertRedirect(route('users.edit', $user));
    auth()->logout();

    $url = null;
    Notification::assertSentTo($user, UserInvitation::class, function (UserInvitation $invitation) use ($user, &$url) {
        $url = $invitation->toMail($user)->actionUrl;

        return true;
    });

    $this->get($url)->assertInertia(fn (Assert $page) => $page
        ->component('auth/AcceptInvitation')
        ->where('email', $user->email)
        ->whereNot('action', null));

    $this->post($url, ['password' => 'one', 'password_confirmation' => 'two'])->assertSessionHasErrors('password');
    $this->post($url, newPassword())->assertSessionHasNoErrors()->assertRedirect(route('login'));

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();

    expect(Auth::attempt(['email' => $user->email, 'password' => 'secret-password']))->toBeTrue();
});

test('an invitation works only once', function () {
    $user = User::factory()->create();
    $url = $user->invitationUrl();

    $this->post($url, newPassword())->assertRedirect(route('login'));
    $this->post($url, newPassword('another-password'));

    expect(Hash::check('secret-password', $user->refresh()->password))->toBeTrue();
    assertInvitationInvalid($url);
});

test('expired, changed and outdated links are rejected', function () {
    [$user, $other] = User::factory()->count(2)->create();
    $url = $user->invitationUrl();

    foreach ([
        str_replace("invitation/{$user->id}", "invitation/{$other->id}", $url),
        str_replace('hash=', 'hash=0', $url),
        route('invitation.edit', $user),
        route('invitation.edit', 999),
    ] as $invalid) {
        assertInvitationInvalid($invalid);
        $this->post($invalid, newPassword())->assertRedirect();
    }

    $this->travel(User::invitationDays() + 1)->days();
    assertInvitationInvalid($url);
    $this->travelBack();

    $user->update(['email' => 'moved@example.com']);
    assertInvitationInvalid($url);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue()
        ->and(Hash::check('password', $other->refresh()->password))->toBeTrue();
});
