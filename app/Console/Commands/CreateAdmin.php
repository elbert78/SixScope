<?php

namespace App\Console\Commands;

use App\Actions\Fortify\PasswordValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('users:create-admin {--name= : Full name} {--email= : Email address} {--password= : Password (omit to be prompted)}')]
class CreateAdmin extends Command
{
    use PasswordValidationRules;

    protected $description = 'Create an Admin user';

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Name', required: true);
        $email = $this->option('email') ?: text('Email', required: true);

        if ($this->option('password')) {
            $plain = (string) $this->option('password');
            $confirmation = $plain;
        } else {
            $plain = password('Password', required: true);
            $confirmation = password('Confirm password', required: true);
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $plain,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $plain,
            'role' => UserRole::Admin,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->info("Admin {$user->email} created.");

        return self::SUCCESS;
    }
}
