<?php

namespace DynamicContent\Tests\Fixtures;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    /** @param  array<string, string>  $input */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, ['password' => ['required', 'string', 'confirmed']])->validate();

        $user->forceFill(['password' => $input['password']])->save();
    }
}
