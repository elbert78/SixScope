<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

#[Signature('users:invite {email : Email address to invite} {--role=member : admin or member}')]
class InviteUser extends Command
{
    protected $description = 'Create an invite and print the acceptance link';

    public function handle(): int
    {
        $email = Str::lower((string) $this->argument('email'));
        $role = UserRole::tryFrom((string) $this->option('role'));

        if (! $role) {
            $this->error('Role must be admin or member.');

            return self::FAILURE;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Invalid email address.');

            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error("{$email} already has an account.");

            return self::FAILURE;
        }

        [, $token] = Invite::issue($email, $role);

        $this->info('Invite created. It expires in '.Invite::VALID_DAYS.' days.');
        $this->line(route('invites.show', $token));

        return self::SUCCESS;
    }
}
