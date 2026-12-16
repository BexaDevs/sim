<?php

namespace App\Support\Modules;

/**
 * A self-contained feature area under modules/{Name} (same pattern as tasharok.org).
 *
 * Each module can ship:
 *   database/migrations/   loaded automatically
 *   routes/admin.php       mounted under /admin, named admin.*, behind auth + admin
 *   routes/public.php      mounted at the site root (web middleware)
 *   routes/api.php         mounted under /api (api middleware, no session)
 *   ui/pages/*.tsx         Inertia pages, referenced as "Name::Page"
 */
abstract class Module
{
    /** Stable id, also used as permission prefix: "lines" -> "lines.view" */
    public string $id;

    /** @var array<string, string> label per locale */
    public array $label = [];

    public string $icon = 'grid';

    /** Sidebar position; modules without a nav route are hidden from the sidebar. */
    public int $order = 100;

    public ?string $navRoute = null;

    /** @var list<array{label: array<string, string>, route: string, permission?: string, icon?: string}> */
    public array $navChildren = [];

    /** @var array<string, array<string, string>> permission => label per locale */
    public array $permissions = [];

    public function __construct(public readonly string $basePath) {}

    public function path(string $relative = ''): string
    {
        return rtrim($this->basePath.'/'.ltrim($relative, '/'), '/');
    }

    public function name(): string
    {
        return basename($this->basePath);
    }

    public function viewPermission(): string
    {
        return $this->id.'.view';
    }

    /** @var list<class-string> artisan commands this module provides */
    public array $commands = [];

    /** Hook for module-specific bindings and observers. */
    public function boot(): void {}

    /** Hook for cron tasks (cPanel runs schedule:run every minute). */
    public function schedule(\Illuminate\Console\Scheduling\Schedule $schedule): void {}
}
