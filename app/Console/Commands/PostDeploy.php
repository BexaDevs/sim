<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Settings;
use Database\Seeders\RolesSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * cPanel has no Terminal: GitHub Actions uploads the code over FTP and then a deploy/pending marker.
 * Cron runs this every minute; it finishes the deploy and removes the marker, or keeps it to retry.
 */
class PostDeploy extends Command
{
    protected $signature = 'simping:post-deploy';

    protected $description = 'Finish an FTP deploy (migrations, roles, first admin, VAPID, caches) when deploy/pending exists';

    /** Code the app no longer ships (left in place it would still be loaded as a module). */
    private const RETIRED = ['modules/Billing', 'modules/Receiver/ui/pages/Pay.tsx'];

    public function handle(): int
    {
        $marker = base_path('deploy/pending');
        if (! is_file($marker)) {
            return self::SUCCESS;
        }
        $sha = trim((string) File::get($marker));

        try {
            foreach (['storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'] as $dir) {
                File::ensureDirectoryExists(base_path($dir));
            }

            // Migrate first: on a fresh server the database cache table does not exist until now,
            // and optimize:clear clears that cache.
            $this->step('migrate', ['--force' => true]);
            $this->step('optimize:clear');
            // Builds are unpacked over the old files, so folders removed from the repo must be deleted here.
            foreach (self::RETIRED as $path) {
                File::isDirectory(base_path($path)) ? File::deleteDirectory(base_path($path)) : File::delete(base_path($path));
            }
            $this->step('db:seed', ['--class' => RolesSeeder::class, '--force' => true]);
            $this->createFirstAdmin();
            if (! Settings::get('vapid_public')) {
                $this->step('simping:vapid');
            }
            if (config('simping.optimize_after_deploy')) {
                $this->step('optimize');
            }

            File::delete($marker);
            $this->log("OK {$sha}");
            $this->info("Deployed {$sha}.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->log("FAILED {$sha}: ".$e->getMessage());
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }

    private function step(string $command, array $args = []): void
    {
        $code = $this->callSilently($command, $args);
        if ($code !== 0) {
            throw new \RuntimeException("{$command} exited with {$code}");
        }
    }

    private function createFirstAdmin(): void
    {
        $email = config('simping.admin_email');
        $password = config('simping.admin_password');
        if (! $email || ! $password || User::role('super-admin')->exists()) {
            return;
        }
        $this->step('simping:create-admin', ['email' => $email, 'password' => $password]);
    }

    private function log(string $line): void
    {
        File::ensureDirectoryExists(storage_path('logs'));
        File::append(storage_path('logs/deploy.log'), '['.now()->toDateTimeString()."] {$line}\n");
    }
}
