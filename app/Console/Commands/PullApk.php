<?php

namespace App\Console\Commands;

use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * GitHub Actions builds and signs the Android sender into the "simping-apk" artifact
 * (simping.apk + version.txt). Cron runs this every minute: it installs a new build
 * at storage/app/apk/simping.apk, served by /download/simping.apk, and records the
 * version so senders' heartbeats offer the update.
 */
class PullApk extends Command
{
    use Concerns\PullsArtifacts;

    protected $signature = 'simping:pull-apk';

    protected $description = 'Install the newest signed Android sender APK built from main';

    private const ARTIFACT = 'simping-apk';

    /** Anything larger is not our APK. */
    private const MAX_BYTES = 100 * 1024 * 1024;

    public function handle(): int
    {
        $token = config('simping.deploy_token');
        if (! $token) {
            return self::SUCCESS;
        }
        $artifact = $this->newestArtifact(config('simping.deploy_repo'), $token, self::ARTIFACT);
        if (! $artifact) {
            return self::SUCCESS;
        }
        $sha = $artifact['workflow_run']['head_sha'];
        $dir = storage_path('app/apk');
        if (is_file("{$dir}/current") && trim(File::get("{$dir}/current")) === $sha) {
            return self::SUCCESS;
        }
        if (($artifact['size_in_bytes'] ?? 0) > self::MAX_BYTES) {
            $this->log("APK FAILED {$sha}: artifact too large");

            return self::FAILURE;
        }

        File::ensureDirectoryExists($dir);
        $zipPath = "{$dir}/download.zip";
        $tmpApk = "{$dir}/simping.apk.new";
        try {
            $this->github($token)->timeout(300)->sink($zipPath)->get($artifact['archive_download_url'])->throw();
            $version = $this->extract($zipPath, $tmpApk);

            rename($tmpApk, "{$dir}/simping.apk"); // atomic: a half-written APK is never served
            File::put("{$dir}/current", $sha);
            Settings::set('latest_app_version', $version);
            Settings::set('apk_url', url('/download/simping.apk'));
            $this->log("APK {$version} {$sha}");

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->log("APK FAILED {$sha}: ".$e->getMessage());
            $this->error($e->getMessage());

            return self::FAILURE;
        } finally {
            File::delete([$zipPath, $tmpApk]);
        }
    }

    /** Writes the APK to $apkPath and returns its version; refuses anything but the two expected entries. */
    private function extract(string $zipPath, string $apkPath): string
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('The APK artifact is not a valid zip file.');
        }
        try {
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $names[] = (string) $zip->getNameIndex($i);
            }
            sort($names);
            if ($names !== ['simping.apk', 'version.txt']) {
                throw new RuntimeException('Unexpected APK artifact contents: '.implode(', ', $names));
            }
            if ($zip->statName('simping.apk')['size'] > self::MAX_BYTES) {
                throw new RuntimeException('The APK is too large.');
            }
            $version = trim((string) $zip->getFromName('version.txt'));
            if (! preg_match('/^\d+\.\d+\.\d+$/', $version)) {
                throw new RuntimeException('Invalid version.txt.');
            }
            $in = $zip->getStream('simping.apk');
            $out = fopen($apkPath, 'wb');
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);

            return $version;
        } finally {
            $zip->close();
        }
    }
}
