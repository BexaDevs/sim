<?php

namespace App\Support\Modules;

final class ModuleRegistry
{
    /** @var array<string, Module> */
    private array $modules = [];

    public function __construct(private readonly string $root) {}

    public function discover(): void
    {
        foreach (glob($this->root.'/*/*Module.php') ?: [] as $file) {
            $dir = dirname($file);
            $class = 'Modules\\'.basename($dir).'\\'.basename($file, '.php');
            if (class_exists($class)) {
                $module = new $class($dir);
                $this->modules[$module->id] = $module;
            }
        }
        uasort($this->modules, fn (Module $a, Module $b) => $a->order <=> $b->order);
    }

    /** @return array<string, Module> */
    public function all(): array
    {
        return $this->modules;
    }

    public function get(string $id): ?Module
    {
        return $this->modules[$id] ?? null;
    }

    /** @return list<string> every permission name declared by modules */
    public function permissions(): array
    {
        $names = [];
        foreach ($this->modules as $module) {
            array_push($names, ...array_keys($module->permissions));
        }

        return array_values(array_unique($names));
    }
}
