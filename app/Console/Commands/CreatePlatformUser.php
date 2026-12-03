<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('app:create-platform-user {role : admin or staff} {name} {email} {--password= : Optional password; prompted securely when omitted}')]
#[Description('Create an administrator or staff login')]
class CreatePlatformUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $role = (string) $this->argument('role');
        if (! in_array($role, [User::ROLE_ADMIN, User::ROLE_STAFF], true)) {
            $this->components->error('Role must be admin or staff.');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('Set a password (12+ characters, mixed case and a number)'));
        $confirmation = $this->option('password') ? $password : $this->secret('Confirm password');
        $validated = Validator::make([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        if ($validated->fails()) {
            foreach ($validated->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user = new User;
        $user->forceFill([
            'name' => $this->argument('name'),
            'email' => mb_strtolower((string) $this->argument('email')),
            'password' => Hash::make($password),
            'role' => $role,
            'status' => 'active',
        ])->save();

        $this->components->info(ucfirst($role).' login created for '.$user->email.'.');

        return self::SUCCESS;
    }
}
