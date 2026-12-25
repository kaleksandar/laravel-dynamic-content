<?php

namespace DynamicContent\Http\Controllers;

use DynamicContent\Notifications\UserInvitation;
use DynamicContent\Support\LinkManager;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class InvitationController extends Controller
{
    /**
     * Email a user a link to set their password.
     */
    public function store(string $user): RedirectResponse
    {
        $user = LinkManager::userModel()::query()->findOrFail($user);

        try {
            $user->notify(new UserInvitation);

            Inertia::flash('toast', ['type' => 'success', 'message' => __('dynamic-content::messages.invitation_sent', ['email' => $user->email])]);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            Inertia::flash('toast', ['type' => 'error', 'message' => __('dynamic-content::messages.invitation_failed')]);
        }

        return back();
    }

    /**
     * Show the page where the invited user sets a password.
     */
    public function edit(Request $request, string $user): Response
    {
        $invited = $this->invitedUser($request, $user);

        return Inertia::render('auth/AcceptInvitation', [
            'email' => $invited?->email,
            // The signed link itself is also where the form is submitted.
            'action' => $invited ? $request->getRequestUri() : null,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Set the password of the invited user.
     */
    public function update(Request $request, string $user, ResetsUserPasswords $passwords): RedirectResponse
    {
        $invited = $this->invitedUser($request, $user);

        if ($invited === null) {
            // Shows that the link is no longer valid.
            return back(fallback: $request->getRequestUri());
        }

        $passwords->reset($invited, $request->only(['password', 'password_confirmation']));

        $invited->forceFill([
            // The link was emailed to this address, so it belongs to them.
            'email_verified_at' => $invited->email_verified_at ?? now(),
            'remember_token' => Str::random(60),
        ])->save();

        event(new PasswordReset($invited));

        return to_route('login')->with('status', __('dynamic-content::messages.password_set'));
    }

    /**
     * The user the link was made for, or null when it is invalid, expired or already used.
     */
    private function invitedUser(Request $request, string $id): ?User
    {
        if (! $request->hasValidSignature()) {
            return null;
        }

        $user = LinkManager::userModel()::query()->find($id);

        return $user && hash_equals($user->invitationHash(), (string) $request->query('hash')) ? $user : null;
    }
}
