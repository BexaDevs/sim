<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Pull-based deploy for cPanel without FTP or SSH. GitHub Actions builds every push to main into the
 * "simping-build" artifact; cron runs this every minute and installs a build it has not installed yet.
 * It then writes deploy/pending, and simping:post-deploy finishes the deploy (migrations, caches).
 * The server only holds a read-only GitHub token: no server credentials live on GitHub.
 */
class PullDeploy extends Command
{
    protected $signature = 'simping:pull-deploy';

    protected $description = 'Install the newest GitHub Actions build of main, if it is not installed yet';

    private const ARTIFACT = 'simping-build';

    private const BRANCH = 'main';

    /** Server-only paths a build may never write. */
    private const PROTECTED = ['.env', 'storage/', 'deploy/'];

    public function handle(): int
    {
        $token = config('simping.deploy_token');
        if (! $token) {
            return self::SUCCESS;
        }
        $root = rtrim(config('simping.deploy_path') ?: base_path(), '/\\');
        $repo = config('simping.deploy_repo');

        $artifact = $this->newestBuild($repo, $token);
        if (! $artifact) {
            return self::SUCCESS;
        }
        $sha = $artifact['workflow_run']['head_sha'];
        $current = "{$root}/deploy/current";
        if (is_file($current) && trim(File::get($current)) === $sha) {
            return self::SUCCESS;
        }

        $zipPath = storage_path('app/pull-deploy.zip');
        try {
            $response = $this->github($token)->timeout(300)->get($artifact['archive_download_url']);
            $response->throw();
            File::ensureDirectoryExists(dirname($zipPath));
            File::put($zipPath, $response->body());

            $this->install($zipPath, $root);

            File::ensureDirectoryExists("{$root}/deploy");
            File::put("{$root}/deploy/pending", $sha);
            File::put($current, $sha);
            $this->log("PULLED {$sha}");
            $this->info("Installed build {$sha}; simping:post-deploy finishes it.");

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->log("PULL FAILED {$sha}: ".$e->getMessage());
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            File::delete($zipPath);
        }
    }

    /** The newest unexpired build of main, or null. */
    private function newestBuild(string $repo, string $token): ?array
    {
        $response = $this->github($token)->get("https://api.github.com/repos/{$repo}/actions/artifacts", [
            'name' => self::ARTIFACT,
            'per_page' => 20,
        ]);
        if (! $response->successful()) {
            $this->log('PULL FAILED listing builds: HTTP '.$response->status());

            return null;
        }

        return collect($response->json('artifacts', []))
            ->first(fn (array $a) => ! $a['expired']
                && ($a['workflow_run']['head_branch'] ?? null) === self::BRANCH
                && ! empty($a['workflow_run']['head_sha']));
    }

    private function install(string $zipPath, string $root): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is not enabled.');
        }
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('The build is not a valid zip file.');
        }
        try {
            // Check every entry before writing anything.
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $this->assertSafe((string) $zip->getNameIndex($i));
            }
            if (! $zip->extractTo($root)) {
                throw new RuntimeException('Could not extract the build.');
            }
        } finally {
            $zip->close();
        }
    }

    private function assertSafe(string $name): void
    {
        $path = preg_replace('#^(\./)+#', '', str_replace('\\', '/', $name));
        $unsafe = $path === '' || str_starts_with($path, '/') || str_contains($path, ':')
            || in_array('..', explode('/', $path), true);
        foreach (self::PROTECTED as $protected) {
            // A file entry must match exactly; a folder entry (ending in /) covers everything inside it.
            $unsafe = $unsafe || $path === rtrim($protected, '/')
                || (str_ends_with($protected, '/') && str_starts_with($path, $protected));
        }
        if ($unsafe) {
            throw new RuntimeException("The build contains a forbidden path: {$name}");
        }
    }

    private function github(string $token): PendingRequest
    {
        return Http::withToken($token)
            ->accept('application/vnd.github+json')
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28']);
    }

    private function log(string $line): void
    {
        File::ensureDirectoryExists(storage_path('logs'));
        File::append(storage_path('logs/deploy.log'), '['.now()->toDateTimeString()."] {$line}\n");
    }
}
