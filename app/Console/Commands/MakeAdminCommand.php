<?php

namespace App\Console\Commands;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Console\Command;

class MakeAdminCommand extends Command
{
    protected $signature = 'wantrix:make-admin {email} {--name=Super Admin} {--password=}';
    protected $description = 'Create (or update) a Super Admin login for the platform owner';

    public function handle(): int
    {
        $password = $this->option('password') ?: $this->secret('Password (min 8 characters)');
        if (strlen((string) $password) < 8) {
            $this->error('Password must be at least 8 characters.');
            return self::FAILURE;
        }

        User::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'password' => $password, 'type' => UserType::SuperAdmin, 'vendor_id' => null, 'role' => null, 'is_active' => true]
        );

        $this->info('Super Admin ready. Log in at /login, you will land on /admin.');
        return self::SUCCESS;
    }
}
