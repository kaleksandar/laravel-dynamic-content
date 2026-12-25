<?php

namespace DynamicContent\Concerns;

use Illuminate\Support\Facades\URL;

/**
 * Add this to the app's user model: the Users section needs the "is_admin" flag and the invitation link.
 *
 * @property bool $is_admin
 */
trait IsManagedUser
{
    public function initializeIsManagedUser(): void
    {
        $this->mergeCasts(['is_admin' => 'boolean']);

        $this->attributes['is_admin'] ??= false;
    }

    /** How many days an invitation link works. */
    public static function invitationDays(): int
    {
        return (int) config('dynamic-content.users.invitation_days', 7);
    }

    /**
     * A signed link where the user can set a password without logging in.
     */
    public function invitationUrl(): string
    {
        return URL::temporarySignedRoute('invitation.edit', now()->addDays(self::invitationDays()), [
            'user' => $this->getKey(),
            'hash' => $this->invitationHash(),
        ]);
    }

    /**
     * Changes with the password and email, so a link works once and only for the address it was sent to.
     */
    public function invitationHash(): string
    {
        return hash_hmac('sha256', "{$this->getKey()}|{$this->email}|{$this->password}", config('app.key'));
    }

    /**
     * Without this user nobody could manage users any more.
     */
    public function isOnlyAdmin(): bool
    {
        return $this->is_admin
            && static::query()->where('is_admin', true)->whereKeyNot($this->getKey())->doesntExist();
    }
}
