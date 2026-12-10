<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create-super-admin {--name=} {--email=}';

    protected $description = 'Creates the single Super Admin account (only if none exists yet).';

    public function handle(): int
    {
        if (User::where('role', Role::SuperAdmin->value)->exists()) {
            $this->error('A Super Admin already exists. To transfer the role use: php artisan admin:recover-super-admin');

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Name');
        $email = $this->option('email') ?: $this->ask('Email');
        $password = $this->secret('Password (min. 10 characters, upper and lower case letters and numbers)');
        $confirm = $this->secret('Repeat the password');

        $validator = Validator::make(compact('name', 'email', 'password') + ['password_confirmation' => $confirm], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
        $user->role = Role::SuperAdmin;
        $user->is_active = true;
        $user->email_verified_at = now();
        $user->save();

        $this->info("Super Admin created: {$email}. Log in at ".url('/admin'));

        return self::SUCCESS;
    }
}
