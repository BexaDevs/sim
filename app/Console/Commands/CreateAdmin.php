<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'simping:create-admin {email} {password} {--name=Admin}';

    protected $description = 'Create (or promote) a super-admin account';

    public function handle(): int
    {
        $user = User::query()->firstOrNew(['email' => $this->argument('email')]);
        $user->name = $user->name ?: $this->option('name');
        $user->password = $this->argument('password');
        $user->save();
        $user->assignRole('super-admin');

        $this->info("Super-admin ready: {$user->email}");

        return self::SUCCESS;
    }
}
