<?php

namespace DynamicContent\Console;

use DynamicContent\Support\LinkManager;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('users:admin {email : The email address of an existing user}')]
#[Description('Make an existing user an admin')]
class MakeAdminCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $user = LinkManager::userModel()::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->components->error('No user has that email address.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => true])->save();

        $this->components->info("{$user->name} is now an admin.");

        return self::SUCCESS;
    }
}
