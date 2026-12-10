<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Emergency procedure, available only to whoever has shell access to the server:
 * transfers the Super Admin role to an existing account (e.g. the owner lost access).
 */
class RecoverSuperAdmin extends Command
{
    protected $signature = 'admin:recover-super-admin {email : Email of the account that will become Super Admin}';

    protected $description = 'Emergency procedure: transfers the Super Admin role to another existing account.';

    public function handle(): int
    {
        $target = User::where('email', $this->argument('email'))->first();

        if (! $target) {
            $this->error('No account with this email. Create it as an administrator in the admin panel first.');

            return self::FAILURE;
        }

        if ($target->isSuperAdmin()) {
            $this->info('This account is already the Super Admin.');

            return self::SUCCESS;
        }

        $current = User::where('role', Role::SuperAdmin->value)->first();
        $this->warn('The Super Admin role will move to: '.$target->email.($current ? ' (current: '.$current->email.', who will become an administrator with no permissions)' : ''));

        if (! $this->confirm('Confirm the transfer?')) {
            return self::FAILURE;
        }

        User::$allowSuperAdminTransfer = true;

        try {
            DB::transaction(function () use ($current, $target) {
                if ($current) {
                    $current->role = Role::Admin;
                    $current->permissions = [];
                    $current->save(); // frees the unique super_admin_slot first
                }
                $target->role = Role::SuperAdmin;
                $target->is_active = true;
                $target->save();
            });
        } finally {
            User::$allowSuperAdminTransfer = false;
        }

        ActivityLogger::log('user.super_admin_transferred', 'Super Admin role transferred via console to '.$target->email, $target);
        $this->info('Done. The new Super Admin is '.$target->email);

        return self::SUCCESS;
    }
}
