<?php

namespace App\Console\Commands\Concerns;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/** Shared by the commands that pull GitHub Actions artifacts of main with the read-only deploy token. */
trait PullsArtifacts
{
    /** The newest unexpired artifact of main with this name, or null. */
    private function newestArtifact(string $repo, string $token, string $name): ?array
    {
        $response = $this->github($token)->get("https://api.github.com/repos/{$repo}/actions/artifacts", [
            'name' => $name,
            'per_page' => 20,
        ]);
        if (! $response->successful()) {
            $this->log("PULL FAILED listing {$name}: HTTP ".$response->status());

            return null;
        }

        return collect($response->json('artifacts', []))
            ->first(fn (array $a) => ! $a['expired']
                && ($a['name'] ?? $name) === $name
                && ($a['workflow_run']['head_branch'] ?? null) === 'main'
                && ! empty($a['workflow_run']['head_sha']));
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
